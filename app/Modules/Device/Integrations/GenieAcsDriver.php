<?php

namespace App\Modules\Device\Integrations;

use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\IntegrationException;
use App\Shared\Integrations\RejectedException;
use App\Shared\Integrations\TimeoutException;
use DateTimeImmutable;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;
use Throwable;

/**
 * AcsDriver over the GenieACS NBI REST API (Driver GenieACS, docs/integrasi.md).
 *
 * - Online: the last inform is newer than `online_within_minutes` (ACS-D).
 * - Tasks are posted with `connection_request`: GenieACS answers 200 when
 *   the device applied the task, 202 when it is queued for the next inform.
 * - Reads are retried on connection errors; tasks never are.
 * - Error messages are written here and never carry request bodies, so a
 *   Wi-Fi password cannot reach a log or a response.
 */
final class GenieAcsDriver implements AcsDriver
{
    private const PAGE_SIZE = 500;

    /**
     * @param  array{url: string, connect_timeout: int, timeout: int, task_timeout_ms: int, read_retries: int, retry_delay_ms: int, online_within_minutes: int}  $settings
     */
    public function __construct(
        private array $settings,
        private GenieAcsParameters $parameters,
    ) {}

    public function listDevices(): array
    {
        $devices = [];
        $skip = 0;

        do {
            $page = $this->read('/devices/', [
                'projection' => $this->projection(),
                'sort' => json_encode(['_id' => 1]),
                'limit' => self::PAGE_SIZE,
                'skip' => $skip,
            ], 'membaca daftar perangkat');

            foreach ($page as $document) {
                $devices[] = $this->device($document);
            }
            $skip += self::PAGE_SIZE;
        } while (count($page) === self::PAGE_SIZE);

        return $devices;
    }

    public function deviceStatus(string $deviceId): DeviceStatus
    {
        $document = $this->find($deviceId);
        $lastInform = $this->lastInform($document);
        $uptime = $this->parameters->read($document, GenieAcsParameters::UPTIME);

        return new DeviceStatus(
            $deviceId,
            $lastInform !== null && $lastInform >= new DateTimeImmutable("-{$this->settings['online_within_minutes']} minutes"),
            $lastInform,
            $this->parameters->read($document, GenieAcsParameters::SSID),
            is_numeric($uptime) ? (int) $uptime : null,
        );
    }

    public function setWifi(string $deviceId, WifiSettings $settings): AcsTask
    {
        $document = $this->find($deviceId);

        return $this->task($deviceId, [
            'name' => 'setParameterValues',
            'parameterValues' => [
                [$this->parameters->writePath($document, GenieAcsParameters::SSID), $settings->ssid, 'xsd:string'],
                [$this->parameters->writePath($document, GenieAcsParameters::WIFI_PASSWORD), $settings->password, 'xsd:string'],
            ],
        ], 'mengubah Wi-Fi');
    }

    public function reboot(string $deviceId): AcsTask
    {
        return $this->task($deviceId, ['name' => 'reboot'], 'me-reboot perangkat');
    }

    /**
     * @return array<string, mixed>
     */
    private function find(string $deviceId): array
    {
        $documents = $this->read('/devices/', [
            'query' => json_encode(['_id' => $deviceId]),
            'projection' => $this->projection(),
        ], 'membaca perangkat');

        return $documents[0] ?? throw new RejectedException("Perangkat {$deviceId} tidak dikenal GenieACS.");
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function device(array $document): AcsDevice
    {
        $identity = $document['_deviceId'] ?? [];

        return new AcsDevice(
            (string) $document['_id'],
            (string) ($identity['_SerialNumber'] ?? ''),
            $this->parameters->vendorLabel((string) ($identity['_Manufacturer'] ?? '')),
            (string) ($identity['_ProductClass'] ?? ''),
            $this->parameters->read($document, GenieAcsParameters::SOFTWARE_VERSION),
            $this->parameters->read($document, GenieAcsParameters::MAC_ADDRESS),
            $this->lastInform($document),
            $this->parameters->read($document, GenieAcsParameters::PPPOE_USERNAME),
        );
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function lastInform(array $document): ?DateTimeImmutable
    {
        if (! is_string($document['_lastInform'] ?? null)) {
            return null;
        }

        try {
            return new DateTimeImmutable($document['_lastInform']);
        } catch (Exception) {
            return null;
        }
    }

    private function projection(): string
    {
        return implode(',', ['_id', '_deviceId', '_lastInform', ...$this->parameters->allPaths()]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function read(string $path, array $query, string $action): array
    {
        $response = $this->send(
            fn (): Response => $this->client()
                ->retry(
                    $this->settings['read_retries'] + 1,
                    $this->settings['retry_delay_ms'],
                    fn (Throwable $exception): bool => $exception instanceof ConnectionException,
                    throw: false,
                )
                ->get($path, $query),
            $action,
        );

        if (! $response->successful() || ! is_array($response->json())) {
            throw new ConnectionFailedException("GenieACS menjawab {$response->status()} saat {$action}.");
        }

        return array_values($response->json());
    }

    /**
     * @param  array<string, mixed>  $task
     */
    private function task(string $deviceId, #[SensitiveParameter] array $task, string $action): AcsTask
    {
        $path = sprintf('/devices/%s/tasks?timeout=%d&connection_request', rawurlencode($deviceId), $this->settings['task_timeout_ms']);
        $response = $this->send(fn (): Response => $this->client()->post($path, $task), $action);

        $status = match ($response->status()) {
            200 => AcsTaskStatus::Done,
            202 => AcsTaskStatus::Queued,
            404 => throw new RejectedException("Perangkat {$deviceId} tidak dikenal GenieACS."),
            400 => throw new RejectedException("GenieACS menolak task saat {$action} pada {$deviceId}."),
            default => throw new ConnectionFailedException("GenieACS menjawab {$response->status()} saat {$action}."),
        };

        return new AcsTask((string) ($response->json('_id') ?? ''), $deviceId, $status);
    }

    /**
     * @param  callable(): Response  $call
     */
    private function send(callable $call, string $action): Response
    {
        try {
            return $call();
        } catch (ConnectionException $exception) {
            throw $this->connectionError($exception, $action);
        }
    }

    /**
     * cURL "Connection timed out" happens while connecting: the server is not
     * there (ConnectionFailed). "Operation timed out" happens after the
     * request was sent: the result is unknown (Timeout).
     */
    private function connectionError(ConnectionException $exception, string $action): IntegrationException
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'Operation timed out') || (str_contains($message, 'timed out') && ! str_contains($message, 'Connection timed out'))) {
            return new TimeoutException("GenieACS tidak menjawab dalam {$this->settings['timeout']} detik saat {$action}.", 0, $exception);
        }

        return new ConnectionFailedException("GenieACS tidak bisa dihubungi saat {$action}.", 0, $exception);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->settings['url'], '/'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout($this->settings['connect_timeout'])
            ->timeout($this->settings['timeout']);
    }
}
