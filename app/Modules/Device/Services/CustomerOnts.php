<?php

namespace App\Modules\Device\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\AcsTaskStatus;
use App\Modules\Device\Models\AcsDevice;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use SensitiveParameter;

/**
 * ONTs of one customer for the field screens (S4.7) and the customer
 * portal: list, live status check, reboot, and Wi-Fi (portal only). Every check and reboot is in the audit trail. An ONT
 * that is not the customer's is a ModelNotFoundException, so a technician
 * cannot reach devices outside the ticket. Driver errors
 * (IntegrationException) reach the caller and nothing is recorded.
 */
class CustomerOnts
{
    public const STATUS_CHECKED = 'ont_status_checked';

    public function __construct(
        private AcsDriver $driver,
        private OntActions $actions,
        private AuditTrail $auditTrail,
    ) {}

    /**
     * @return list<CustomerOnt>
     */
    public function of(int $customerId): array
    {
        return AcsDevice::query()->where('customer_id', $customerId)->orderBy('serial_number')->get()
            ->map(fn (AcsDevice $device): CustomerOnt => $this->fromStored($device))
            ->all();
    }

    /**
     * @throws ModelNotFoundException
     */
    public function checkStatus(int $customerId, int $acsDeviceId): CustomerOnt
    {
        $device = $this->deviceOf($customerId, $acsDeviceId);
        $status = $this->driver->deviceStatus($device->genieacs_id);

        $this->auditTrail->action($device, self::STATUS_CHECKED, [
            'online' => $status->online,
            'last_inform_at' => $status->lastInformAt?->format(DATE_ATOM),
        ]);

        return new CustomerOnt(
            $device->id, $device->serial_number, $device->vendor, $device->product_class,
            $status->online, $status->lastInformAt ?? $device->last_inform_at, $status->uptimeSeconds, live: true,
            macAddress: $device->mac_address, ssid: $status->ssid,
        );
    }

    /**
     * @return bool true when done now, false when queued until the ONT is back
     *
     * @throws ModelNotFoundException
     */
    public function reboot(int $customerId, int $acsDeviceId): bool
    {
        $device = $this->deviceOf($customerId, $acsDeviceId);

        return $this->actions->reboot($device->id)->status === AcsTaskStatus::Done;
    }

    /**
     * New SSID and Wi-Fi password (customer portal). The password is never
     * stored or recorded.
     *
     * @return bool true when applied now, false when queued until the ONT is back
     *
     * @throws ModelNotFoundException
     */
    public function setWifi(int $customerId, int $acsDeviceId, string $ssid, #[SensitiveParameter] string $password): bool
    {
        $device = $this->deviceOf($customerId, $acsDeviceId);

        return $this->actions->setWifi($device->id, $ssid, $password)->status === AcsTaskStatus::Done;
    }

    private function deviceOf(int $customerId, int $acsDeviceId): AcsDevice
    {
        return AcsDevice::query()->where('customer_id', $customerId)->findOrFail($acsDeviceId);
    }

    private function fromStored(AcsDevice $device): CustomerOnt
    {
        return new CustomerOnt($device->id, $device->serial_number, $device->vendor, $device->product_class, $device->isOnline(), $device->last_inform_at, macAddress: $device->mac_address);
    }
}
