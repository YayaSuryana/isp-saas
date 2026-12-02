<?php

namespace App\Modules\Customer\Services;

use App\Modules\Customer\Models\InternetService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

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

    /**
     * Services per router that are not terminated, for the router list and
     * the delete check. Tenant-wide: a router's services may belong to
     * customers the user's branch does not show.
     *
     * @return array<int, array{running: int, active: int}> router id => counts
     */
    public function countsByRouter(): array
    {
        return DB::table('internet_services')
            ->where('tenant_id', app(TenantContext::class)->id())
            ->where('status', '!=', CustomerStatus::Terminated->value)
            ->selectRaw("router_id, count(*) as running, count(*) filter (where status = 'active') as active")
            ->groupBy('router_id')
            ->get()
            ->mapWithKeys(fn ($row): array => [(int) $row->router_id => ['running' => (int) $row->running, 'active' => (int) $row->active]])
            ->all();
    }
}
