<?php

namespace Tests\Feature\Integrations\Contracts;

use App\Modules\Device\Integrations\AcsDevice;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\AcsTaskStatus;
use App\Modules\Device\Integrations\WifiSettings;
use App\Shared\Integrations\RejectedException;
use Tests\TestCase;

/**
 * Behaviour every AcsDriver must have (docs/integrasi.md).
 */
abstract class AcsDriverContract extends TestCase
{
    abstract protected function driver(): AcsDriver;

    /**
     * A device that answers connection requests now.
     */
    abstract protected function onlineDeviceId(): string;

    /**
     * A device that does not answer (powered off).
     */
    abstract protected function offlineDeviceId(): string;

    public function test_lists_known_devices(): void
    {
        $devices = $this->driver()->listDevices();

        $this->assertContainsOnlyInstancesOf(AcsDevice::class, $devices);
        $ids = array_map(fn (AcsDevice $device) => $device->id, $devices);
        $this->assertContains($this->onlineDeviceId(), $ids);
        $this->assertSame(array_unique($ids), $ids);
    }

    public function test_status_of_online_and_offline_device(): void
    {
        $this->assertTrue($this->driver()->deviceStatus($this->onlineDeviceId())->online);
        $this->assertFalse($this->driver()->deviceStatus($this->offlineDeviceId())->online);
    }

    public function test_unknown_device_is_rejected(): void
    {
        $this->expectException(RejectedException::class);

        $this->driver()->deviceStatus('contract-no-such-device');
    }

    public function test_set_wifi_on_online_device_takes_effect(): void
    {
        $task = $this->driver()->setWifi($this->onlineDeviceId(), new WifiSettings('Contract-WiFi', 'rahasia-123'));

        $this->assertSame(AcsTaskStatus::Done, $task->status);
        $this->assertSame($this->onlineDeviceId(), $task->deviceId);
        $this->assertNotSame('', $task->id);
        $this->assertSame('Contract-WiFi', $this->driver()->deviceStatus($this->onlineDeviceId())->ssid);
    }

    public function test_tasks_for_offline_device_are_queued(): void
    {
        $this->assertSame(AcsTaskStatus::Queued, $this->driver()->reboot($this->offlineDeviceId())->status);
        $this->assertSame(AcsTaskStatus::Queued, $this->driver()->setWifi($this->offlineDeviceId(), new WifiSettings('Antre', 'rahasia-123'))->status);
    }

    public function test_reboot_online_device(): void
    {
        $task = $this->driver()->reboot($this->onlineDeviceId());

        $this->assertSame(AcsTaskStatus::Done, $task->status);
    }

    public function test_tasks_for_unknown_device_are_rejected(): void
    {
        $this->expectException(RejectedException::class);

        $this->driver()->reboot('contract-no-such-device');
    }
}
