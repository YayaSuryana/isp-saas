<?php

namespace App\Modules\Customer\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Customer\Models\InternetService;
use InvalidArgumentException;

/**
 * Isolation and restoration of an internet service (S3.4). Billing
 * (auto-isolir) and the manual action (billing.isolate) call this; the
 * model then dispatches InternetServiceChanged and Network moves the user
 * to the isolation profile and cuts the session. Every change is in
 * audit_logs with its reason; without a signed-in user the actor is the
 * system (user_id empty).
 */
class InternetServiceStatus
{
    public function __construct(private AuditTrail $audit) {}

    /**
     * @return bool false when the service was not active
     */
    public function isolate(int $serviceId, string $reason): bool
    {
        return $this->change($serviceId, CustomerStatus::Active, CustomerStatus::Isolated, $reason);
    }

    /**
     * @return bool false when the service was not isolated
     */
    public function restore(int $serviceId, string $reason): bool
    {
        return $this->change($serviceId, CustomerStatus::Isolated, CustomerStatus::Active, $reason);
    }

    /**
     * Current status, or null when the service is not in the active tenant.
     */
    public function current(int $serviceId): ?CustomerStatus
    {
        $status = InternetService::query()->whereKey($serviceId)->value('status');

        return $status === null ? null : CustomerStatus::from($status);
    }

    private function change(int $serviceId, CustomerStatus $from, CustomerStatus $to, string $reason): bool
    {
        $service = InternetService::query()->find($serviceId)
            ?? throw new InvalidArgumentException("Layanan internet {$serviceId} tidak ditemukan di tenant aktif.");

        if ($service->status !== $from->value) {
            return false;
        }

        $service->update(['status' => $to->value]);
        $this->audit->updated($service, ['status' => $from->value], ['status' => $to->value, 'reason' => $reason]);

        return true;
    }
}
