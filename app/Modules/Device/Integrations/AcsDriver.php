<?php

namespace App\Modules\Device\Integrations;

use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RejectedException;
use App\Shared\Integrations\TimeoutException;

/**
 * TR-069 through GenieACS (KAK Modul 5). One GenieACS instance serves every
 * tenant (docs/schema.md, acs_devices.genieacs_id). Contract in
 * docs/integrasi.md, checked by AcsDriverContract.
 *
 * Device ids are GenieACS `_id` values. An unknown id throws
 * RejectedException. Every method may throw ConnectionFailedException or
 * TimeoutException.
 */
interface AcsDriver
{
    /**
     * @return list<AcsDevice>
     *
     * @throws ConnectionFailedException|TimeoutException
     */
    public function listDevices(): array;

    /**
     * @throws RejectedException when the device is unknown
     */
    public function deviceStatus(string $deviceId): DeviceStatus;

    /**
     * Changes SSID and Wi-Fi password. Done at once when the device answers
     * the connection request; queued until its next inform otherwise.
     */
    public function setWifi(string $deviceId, WifiSettings $settings): AcsTask;

    /**
     * Same delivery rule as setWifi().
     */
    public function reboot(string $deviceId): AcsTask;
}
