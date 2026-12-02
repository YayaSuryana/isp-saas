<?php

namespace App\Modules\Customer\Services;

use App\Modules\Customer\Models\InternetService;

/**
 * Read access to internet services for other modules. Runs in the active
 * tenant (TenantContext).
 */
class InternetServiceDirectory
{
    public function find(int $serviceId): ?InternetServiceRecord
    {
        $service = InternetService::query()->find($serviceId);

        return $service === null ? null : $this->record($service);
    }

    /**
     * @return iterable<InternetServiceRecord>
     */
    public function all(): iterable
    {
        foreach (InternetService::query()->orderBy('id')->cursor() as $service) {
            yield $this->record($service);
        }
    }

    private function record(InternetService $service): InternetServiceRecord
    {
        return new InternetServiceRecord(
            $service->id,
            $service->tenant_id,
            $service->username,
            $service->password,
            $service->static_ip,
            CustomerStatus::from($service->status),
            $service->router_id,
            $service->profile_id,
        );
    }
}
