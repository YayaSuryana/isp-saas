<?php

namespace Tests\Feature\Integrations\GenieAcs;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * In-memory GenieACS NBI behind Http::fake (decision ACS-E), so the real
 * GenieAcsDriver runs against the same answers GenieACS 1.2 gives:
 *
 * - GET /devices/?query=&projection=&sort=&limit=&skip= returns a JSON array
 *   of device documents (parameters nested, values in `_value`).
 * - POST /devices/{id}/tasks?timeout=&connection_request answers 200 when
 *   the device takes the connection request and applies the task, 202 when
 *   it is queued, 404 for an unknown device.
 */
final class FakeGenieAcsNbi
{
    public const URL = 'http://genieacs.test:7557';

    /** @var array<string, array<string, mixed>> */
    private array $devices = [];

    /** @var array<string, bool> device id => answers connection requests */
    private array $reachable = [];

    /** @var list<array{deviceId: string, task: array<string, mixed>, status: int}> */
    public array $tasks = [];

    /** @var list<array{method: string, path: string, query: array<string, mixed>}> */
    public array $requests = [];

    private ?string $connectionError = null;

    private ?int $errorStatus = null;

    private int $taskSequence = 0;

    public static function install(): self
    {
        $nbi = new self;
        Http::preventStrayRequests();
        Http::fake([self::URL.'/*' => fn (Request $request) => $nbi->handle($request)]);

        return $nbi;
    }

    /**
     * @param  array<string, string|int>  $parameters  TR-069 path => value
     */
    public function addDevice(string $id, string $manufacturer, string $productClass, string $serial, array $parameters = [], ?string $lastInform = 'now', bool $reachable = true): self
    {
        $document = [
            '_id' => $id,
            '_deviceId' => ['_Manufacturer' => $manufacturer, '_OUI' => '000000', '_ProductClass' => $productClass, '_SerialNumber' => $serial],
            '_registered' => gmdate('Y-m-d\TH:i:s.000\Z', strtotime('-30 days')),
        ];
        if ($lastInform !== null) {
            $document['_lastInform'] = gmdate('Y-m-d\TH:i:s.000\Z', strtotime($lastInform));
        }
        foreach ($parameters as $path => $value) {
            $this->setValue($document, $path, $value);
        }

        $this->devices[$id] = $document;
        $this->reachable[$id] = $reachable;

        return $this;
    }

    /**
     * Every request fails like cURL does, e.g. "cURL error 7: Failed to connect".
     */
    public function failWith(?string $curlMessage): self
    {
        $this->connectionError = $curlMessage;

        return $this;
    }

    /**
     * Every request is answered with this HTTP status, e.g. 500.
     */
    public function answerWith(?int $status): self
    {
        $this->errorStatus = $status;

        return $this;
    }

    public function value(string $deviceId, string $path): mixed
    {
        $node = $this->devices[$deviceId];
        foreach (explode('.', $path) as $segment) {
            $node = $node[$segment] ?? null;
        }

        return $node['_value'] ?? null;
    }

    private function handle(Request $request): mixed
    {
        $url = parse_url($request->url());
        parse_str($url['query'] ?? '', $query);
        $path = $url['path'] ?? '/';
        $this->requests[] = ['method' => $request->method(), 'path' => $path, 'query' => $query];

        if ($this->connectionError !== null) {
            throw new ConnectionException($this->connectionError);
        }
        if ($this->errorStatus !== null) {
            return Http::response('Error', $this->errorStatus);
        }

        if ($request->method() === 'GET' && $path === '/devices/') {
            return Http::response($this->search($query));
        }

        if ($request->method() === 'POST' && preg_match('#^/devices/([^/]+)/tasks$#', $path, $match)) {
            return $this->postTask(rawurldecode($match[1]), $request->data(), array_key_exists('connection_request', $query));
        }

        return Http::response('Not found', 404);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function search(array $query): array
    {
        $filter = isset($query['query']) ? json_decode($query['query'], true) : [];
        $devices = $this->devices;
        ksort($devices);

        $matches = array_values(array_filter($devices, fn (array $device): bool => ! isset($filter['_id']) || $device['_id'] === $filter['_id']));

        return array_slice($matches, (int) ($query['skip'] ?? 0), isset($query['limit']) ? (int) $query['limit'] : null);
    }

    /**
     * @param  array<string, mixed>  $task
     */
    private function postTask(string $deviceId, array $task, bool $connectionRequest): mixed
    {
        if (! isset($this->devices[$deviceId])) {
            return Http::response('No such device', 404);
        }
        if (! in_array($task['name'] ?? null, ['setParameterValues', 'reboot'], true)) {
            return Http::response('Invalid task', 400);
        }

        $stored = ['_id' => sprintf('%024x', ++$this->taskSequence), 'device' => $deviceId, ...$task, 'timestamp' => gmdate('c')];
        $done = $connectionRequest && $this->reachable[$deviceId];

        if ($done && $task['name'] === 'setParameterValues') {
            foreach ($task['parameterValues'] as [$path, $value]) {
                $this->setValue($this->devices[$deviceId], $path, $value);
            }
        }
        if ($done) {
            $this->devices[$deviceId]['_lastInform'] = gmdate('Y-m-d\TH:i:s.000\Z');
        }

        $status = $done ? 200 : 202;
        $this->tasks[] = ['deviceId' => $deviceId, 'task' => $task, 'status' => $status];

        return Http::response($stored, $status);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function setValue(array &$document, string $path, mixed $value): void
    {
        $node = &$document;
        foreach (explode('.', $path) as $segment) {
            $node[$segment] ??= [];
            $node = &$node[$segment];
        }
        $node = ['_value' => $value, '_type' => 'xsd:string', '_timestamp' => gmdate('c'), '_writable' => true];
    }
}
