<?php

namespace App\Modules\Device\Integrations;

use App\Shared\Integrations\FakeBehaviour;
use App\Shared\Integrations\RejectedException;
use DateTimeImmutable;

/**
 * In-memory AcsDriver for development and tests. Starts empty; tests add
 * devices with addDevice(). Online devices apply tasks at once; offline
 * devices queue them until comeOnline().
 */
class FakeAcsDriver implements AcsDriver
{
    use FakeBehaviour;

    /** @var array<string, array{device: AcsDevice, online: bool, ssid: ?string, bootedAt: int}> */
    private array $devices = [];

    /** @var array<string, list<array{task: AcsTask, apply: callable(): void}>> */
    private array $pending = [];

    private int $taskSequence = 0;

    public function addDevice(AcsDevice $device, bool $online = true, ?string $ssid = null): static
    {
        $this->devices[$device->id] = ['device' => $device, 'online' => $online, 'ssid' => $ssid, 'bootedAt' => time() - 3600];

        return $this;
    }

    /**
     * The device informs again: queued tasks are applied.
     */
    public function comeOnline(string $deviceId): static
    {
        $this->device($deviceId);
        $this->devices[$deviceId]['online'] = true;

        foreach ($this->pending[$deviceId] ?? [] as $pending) {
            ($pending['apply'])();
        }
        $this->pending[$deviceId] = [];

        return $this;
    }

    /**
     * @return list<AcsTask>
     */
    public function queuedTasks(string $deviceId): array
    {
        return array_map(fn (array $pending): AcsTask => $pending['task'], $this->pending[$deviceId] ?? []);
    }

    public function listDevices(): array
    {
        $this->record(__FUNCTION__, []);

        return array_values(array_map(fn (array $entry): AcsDevice => $entry['device'], $this->devices));
    }

    public function deviceStatus(string $deviceId): DeviceStatus
    {
        $this->record(__FUNCTION__, [$deviceId]);
        $entry = $this->device($deviceId);

        return new DeviceStatus(
            $deviceId,
            $entry['online'],
            $entry['device']->lastInformAt ?? new DateTimeImmutable,
            $entry['ssid'],
            $entry['online'] ? time() - $entry['bootedAt'] : null,
        );
    }

    public function setWifi(string $deviceId, WifiSettings $settings): AcsTask
    {
        $this->record(__FUNCTION__, [$deviceId, $settings]);

        return $this->deliver($deviceId, function () use ($deviceId, $settings): void {
            $this->devices[$deviceId]['ssid'] = $settings->ssid;
        });
    }

    public function reboot(string $deviceId): AcsTask
    {
        $this->record(__FUNCTION__, [$deviceId]);

        return $this->deliver($deviceId, function () use ($deviceId): void {
            $this->devices[$deviceId]['bootedAt'] = time();
        });
    }

    /**
     * @param  callable(): void  $apply
     */
    private function deliver(string $deviceId, callable $apply): AcsTask
    {
        $entry = $this->device($deviceId);
        $id = 'fake-task-'.++$this->taskSequence;

        if ($entry['online']) {
            $apply();

            return new AcsTask($id, $deviceId, AcsTaskStatus::Done);
        }

        $task = new AcsTask($id, $deviceId, AcsTaskStatus::Queued);
        $this->pending[$deviceId][] = ['task' => $task, 'apply' => $apply];

        return $task;
    }

    /**
     * @return array{device: AcsDevice, online: bool, ssid: ?string, bootedAt: int}
     */
    private function device(string $deviceId): array
    {
        return $this->devices[$deviceId] ?? throw new RejectedException("Perangkat {$deviceId} tidak dikenal GenieACS.");
    }
}
