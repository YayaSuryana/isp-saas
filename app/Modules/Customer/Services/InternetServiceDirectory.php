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

    /**
     * Services billed every period: active and isolated ones (isolation is a
     * consequence of not paying; the subscription goes on), activated at
     * some time. Pending and terminated services are not billed.
     *
     * @return iterable<BillableService>
     */
    public function billable(): iterable
    {
        $services = InternetService::query()
            ->whereIn('status', [CustomerStatus::Active->value, CustomerStatus::Isolated->value])
            ->whereNotNull('installed_at')
            ->orderBy('id')
            ->cursor();

        foreach ($services as $service) {
            yield new BillableService(
                $service->id,
                $service->customer_id,
                $service->billing_package_id,
                (string) $service->billing_cycle,
                CustomerStatus::from($service->status),
                $service->installed_at->toDateTimeImmutable(),
            );
        }
    }

    /**
     * Status of each given service in the active tenant; unknown ids are left out.
     *
     * @param  list<int>  $serviceIds
     * @return array<int, CustomerStatus> service id => status
     */
    public function statuses(array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        return InternetService::query()->whereKey($serviceIds)->pluck('status', 'id')
            ->map(fn (string $status): CustomerStatus => CustomerStatus::from($status))
            ->all();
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

    /**
     * Owner of each PPPoE username, across all tenants (usernames are unique
     * globally). For linking ONTs reported by GenieACS to a customer service
     * (decision ACS-B), which runs outside any tenant.
     *
     * @param  list<string>  $usernames
     * @return array<string, array{tenantId: int, customerId: int, serviceId: int}> username => owner
     */
    public function ownersOfUsernames(array $usernames): array
    {
        if ($usernames === []) {
            return [];
        }

        return DB::table('internet_services')
            ->whereIn('username', array_values(array_unique($usernames)))
            ->get(['id', 'tenant_id', 'customer_id', 'username'])
            ->mapWithKeys(fn ($row): array => [$row->username => ['tenantId' => (int) $row->tenant_id, 'customerId' => (int) $row->customer_id, 'serviceId' => (int) $row->id]])
            ->all();
    }
}
