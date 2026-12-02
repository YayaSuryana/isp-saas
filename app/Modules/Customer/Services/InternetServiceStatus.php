<?php

namespace App\Modules\Customer\Services;

use App\Modules\Customer\Models\InternetService;
use InvalidArgumentException;

/**
 * Isolation and restoration of an internet service (S3.4). Billing
 * (auto-isolir) and the manual action (billing.isolate) call this; the
 * model then dispatches InternetServiceChanged and Network moves the user
 * to the isolation profile and cuts the session.
 */
class InternetServiceStatus
{
    /**
     * @return bool false when the service was already isolated
     */
    public function isolate(int $serviceId): bool
    {
        return $this->change($serviceId, CustomerStatus::Active, CustomerStatus::Isolated);
    }

    /**
     * @return bool false when the service was not isolated
     */
    public function restore(int $serviceId): bool
    {
        return $this->change($serviceId, CustomerStatus::Isolated, CustomerStatus::Active);
    }

    private function change(int $serviceId, CustomerStatus $from, CustomerStatus $to): bool
    {
        $service = InternetService::query()->find($serviceId)
            ?? throw new InvalidArgumentException("Layanan internet {$serviceId} tidak ditemukan di tenant aktif.");

        if ($service->status !== $from->value) {
            return false;
        }

        $service->update(['status' => $to->value]);

        return true;
    }
}
