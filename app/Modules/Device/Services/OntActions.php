<?php

namespace App\Modules\Device\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\AcsTask;
use App\Modules\Device\Integrations\WifiSettings;
use App\Modules\Device\Models\AcsDevice;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use SensitiveParameter;

/**
 * Changes made to a customer's ONT through GenieACS, recorded in the audit
 * trail (docs/rbac.md: every mutation). Runs in the active tenant; the caller
 * checks device.ont.configure or device.ont.reboot.
 *
 * Only actions GenieACS accepted (done or queued) are recorded; a driver
 * error reaches the caller and nothing is written. The Wi-Fi password is
 * never stored, only that it was changed.
 */
class OntActions
{
    public const WIFI_CHANGED = 'ont_wifi_changed';

    public const REBOOTED = 'ont_rebooted';

    public function __construct(
        private AcsDriver $driver,
        private AuditTrail $auditTrail,
    ) {}

    /**
     * @throws ModelNotFoundException when the device is not in this tenant
     */
    public function setWifi(int $acsDeviceId, string $ssid, #[SensitiveParameter] string $password): AcsTask
    {
        $device = AcsDevice::query()->findOrFail($acsDeviceId);
        $task = $this->driver->setWifi($device->genieacs_id, new WifiSettings($ssid, $password));

        $this->auditTrail->action($device, self::WIFI_CHANGED, [
            'ssid' => $ssid,
            'wifi_password_changed' => true,
            ...$this->taskValues($task),
        ]);

        return $task;
    }

    /**
     * @throws ModelNotFoundException when the device is not in this tenant
     */
    public function reboot(int $acsDeviceId): AcsTask
    {
        $device = AcsDevice::query()->findOrFail($acsDeviceId);
        $task = $this->driver->reboot($device->genieacs_id);

        $this->auditTrail->action($device, self::REBOOTED, $this->taskValues($task));

        return $task;
    }

    /**
     * @return array{genieacs_id: string, task_id: string, task_status: string}
     */
    private function taskValues(AcsTask $task): array
    {
        return ['genieacs_id' => $task->deviceId, 'task_id' => $task->id, 'task_status' => $task->status->value];
    }
}
