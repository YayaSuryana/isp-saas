<?php

namespace App\Modules\Device\Jobs;

use App\Modules\Customer\Services\InternetServiceDirectory;
use App\Modules\Device\Integrations\AcsDevice;
use App\Modules\Device\Integrations\AcsDriver;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Copies the devices GenieACS knows into acs_devices (Driver GenieACS).
 *
 * A device is linked to tenant, customer and service through the PPPoE
 * username stored on the ONT (decision ACS-B). acs_devices.customer_id is
 * required, so a device without a matching username is not stored; the
 * counts are logged and returned. Devices that disappear from GenieACS stay
 * in acs_devices with their last known inform time.
 */
class SyncAcsDevices implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 30;

    public int $timeout = 120;

    public int $uniqueFor = 600;

    /**
     * @return array{devices: int, stored: int, unmatched: int, withoutUsername: int}
     */
    public function handle(AcsDriver $driver, InternetServiceDirectory $services): array
    {
        $devices = $driver->listDevices();
        $owners = $services->ownersOfUsernames(array_values(array_filter(array_map(
            fn (AcsDevice $device): ?string => $device->pppoeUsername, $devices,
        ))));

        $rows = [];
        $withoutUsername = 0;
        $unmatched = 0;
        $now = now();

        foreach ($devices as $device) {
            if ($device->pppoeUsername === null) {
                $withoutUsername++;

                continue;
            }
            $owner = $owners[$device->pppoeUsername] ?? null;
            if ($owner === null) {
                $unmatched++;

                continue;
            }

            $rows[] = [
                'genieacs_id' => $device->id,
                'tenant_id' => $owner['tenantId'],
                'customer_id' => $owner['customerId'],
                'internet_service_id' => $owner['serviceId'],
                'serial_number' => mb_substr($device->serialNumber, 0, 100),
                'mac_address' => self::macAddress($device->macAddress),
                'vendor' => self::limited($device->vendor),
                'product_class' => self::limited($device->productClass),
                'software_version' => self::limited($device->softwareVersion),
                'last_inform_at' => $device->lastInformAt,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('acs_devices')->upsert($chunk, ['genieacs_id'], [
                'tenant_id', 'customer_id', 'internet_service_id', 'serial_number', 'mac_address',
                'vendor', 'product_class', 'software_version', 'last_inform_at', 'updated_at',
            ]);
        }

        $result = ['devices' => count($devices), 'stored' => count($rows), 'unmatched' => $unmatched, 'withoutUsername' => $withoutUsername];
        Log::info('Sinkron perangkat GenieACS selesai.', $result);

        return $result;
    }

    /**
     * acs_devices.mac_address is a PostgreSQL macaddr: anything else becomes null
     * instead of failing the whole batch.
     */
    private static function macAddress(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $hex = strtolower((string) preg_replace('/[^0-9a-fA-F]/', '', $value));

        return strlen($hex) === 12 && preg_match('/^[0-9a-fA-F]{2}([:-]?[0-9a-fA-F]{2}){5}$/', trim($value)) === 1
            ? implode(':', str_split($hex, 2))
            : null;
    }

    private static function limited(?string $value): ?string
    {
        return $value === null || $value === '' ? null : mb_substr($value, 0, 100);
    }
}
