<?php

namespace App\Modules\Customer\Services;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Read access to customers for other modules, in the active tenant and,
 * for a user bound to a branch, only that branch (BelongsToBranch).
 */
class CustomerDirectory
{
    public function __construct(private BranchContext $branchContext) {}

    /**
     * Customers the current user may see, or null when every customer of the
     * tenant is visible (no branch restriction).
     *
     * @return list<int>|null
     */
    public function visibleIds(): ?array
    {
        if (! $this->branchContext->has()) {
            return null;
        }

        return Customer::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * Subquery of the ids of the customers the current user may see,
     * optionally only those of one branch; null when it would not narrow
     * anything (no branch restriction and no branch asked). For aggregates
     * and exports, where loading every id into PHP would not scale.
     */
    public function visibleQuery(?int $branchId = null): ?Builder
    {
        if (! $this->branchContext->has() && $branchId === null) {
            return null;
        }

        $branch = $this->branchContext->has() ? $this->branchContext->id() : $branchId;

        return DB::table('customers')
            ->select('id')
            ->where('tenant_id', app(TenantContext::class)->id())
            ->where('branch_id', $branch)
            ->when($this->branchContext->has() && $branchId !== null && $branchId !== $branch, fn (Builder $query) => $query->whereRaw('false'));
    }

    /**
     * Subquery of internet service id and billing package id of the active
     * tenant (columns id, billing_package_id), to group billing figures by
     * package in SQL.
     */
    public function servicePackageQuery(): Builder
    {
        return DB::table('internet_services')
            ->select(['id', 'billing_package_id'])
            ->where('tenant_id', app(TenantContext::class)->id());
    }

    /**
     * Subquery of id, code, name of every customer of the active tenant
     * (deleted ones too), to put customer columns in exports. Narrow it
     * with visibleQuery().
     */
    public function identityQuery(): Builder
    {
        return DB::table('customers')
            ->select(['id', 'code', 'name'])
            ->where('tenant_id', app(TenantContext::class)->id());
    }

    /**
     * Visible customers whose name or code contains the term.
     *
     * @return list<int>
     */
    public function idsMatching(string $term): array
    {
        return Customer::query()
            ->where(fn ($query) => $query->whereLike('name', "%{$term}%")->orWhereLike('code', "%{$term}%"))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Name and code of the visible customers among the ids.
     *
     * @param  list<int>  $customerIds
     * @return array<int, array{name: string, code: string, phone: ?string, status: string}>
     */
    public function summaries(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return Customer::query()
            ->whereIn('id', array_values(array_unique($customerIds)))
            ->get(['id', 'name', 'code', 'phone', 'status'])
            ->mapWithKeys(fn (Customer $customer): array => [$customer->id => ['name' => $customer->name, 'code' => $customer->code, 'phone' => $customer->phone, 'status' => $customer->status]])
            ->all();
    }

    /**
     * Subquery of the ids of customers that hold an ODP port: not deleted and
     * not terminated (decision GIS-D). Tenant wide, whatever the user's
     * branch, because a port is taken for everyone.
     */
    public function portHolders(): Builder
    {
        return DB::table('customers')
            ->select('id')
            ->where('tenant_id', app(TenantContext::class)->id())
            ->whereNull('deleted_at')
            ->where('status', '!=', CustomerStatus::Terminated->value);
    }

    /**
     * PPPoE username per internet service id.
     *
     * @param  list<int>  $serviceIds
     * @return array<int, string>
     */
    public function serviceUsernames(array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        return InternetService::query()
            ->whereIn('id', array_values(array_unique($serviceIds)))
            ->pluck('username', 'id')
            ->all();
    }

    /**
     * Contact of one visible customer, for receipts.
     *
     * @return array{name: string, code: string, phone: ?string, email: ?string}|null
     */
    public function contact(int $customerId): ?array
    {
        $customer = Customer::query()->find($customerId, ['id', 'name', 'code', 'phone', 'email']);

        return $customer === null ? null : ['name' => $customer->name, 'code' => $customer->code, 'phone' => $customer->phone, 'email' => $customer->email];
    }

    /**
     * Billing package id per internet service id.
     *
     * @param  list<int>  $serviceIds
     * @return array<int, int>
     */
    public function servicePackages(array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        return InternetService::query()
            ->whereIn('id', array_values(array_unique($serviceIds)))
            ->pluck('billing_package_id', 'id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Customers of the area with at least one active internet service, for
     * GAMAS notices (decision NTF-D: isolated services are left out). Tenant
     * wide: a GAMAS reaches every customer of the area.
     *
     * @return iterable<array{id: int, name: string, phone: ?string}>
     */
    public function reachableInArea(int $areaId): iterable
    {
        $customers = Customer::query()
            ->where('area_id', $areaId)
            ->whereIn('id', InternetService::query()->select('customer_id')->where('status', CustomerStatus::Active->value))
            ->orderBy('id')
            ->cursor();

        foreach ($customers as $customer) {
            yield ['id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone];
        }
    }

    public function countReachableInArea(int $areaId): int
    {
        return Customer::query()
            ->where('area_id', $areaId)
            ->whereIn('id', InternetService::query()->select('customer_id')->where('status', CustomerStatus::Active->value))
            ->count();
    }

    /**
     * Branch and area of a visible customer.
     *
     * @return array{branchId: int, areaId: int}|null
     */
    public function locationOf(int $customerId): ?array
    {
        $customer = Customer::query()->find($customerId, ['id', 'branch_id', 'area_id']);

        return $customer === null ? null : ['branchId' => (int) $customer->branch_id, 'areaId' => (int) $customer->area_id];
    }

    /**
     * Card lines of the field taskboard (S4.7) for the visible customers
     * among the ids: contact, address, and the package of their first
     * internet service.
     *
     * @param  list<int>  $customerIds
     * @return array<int, array{name: string, code: string, phone: ?string, address: ?string, packageId: ?int}>
     */
    public function fieldSummaries(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $packages = InternetService::query()
            ->whereIn('customer_id', array_values(array_unique($customerIds)))
            ->orderBy('id')
            ->get(['customer_id', 'billing_package_id'])
            ->unique('customer_id')
            ->pluck('billing_package_id', 'customer_id');

        return Customer::query()
            ->whereIn('id', array_values(array_unique($customerIds)))
            ->get(['id', 'name', 'code', 'phone', 'address'])
            ->mapWithKeys(fn (Customer $customer): array => [$customer->id => [
                'name' => $customer->name, 'code' => $customer->code, 'phone' => $customer->phone, 'address' => $customer->address,
                'packageId' => isset($packages[$customer->id]) ? (int) $packages[$customer->id] : null,
            ]])
            ->all();
    }

    /**
     * What a technician needs at the customer's door (S4.7): contact,
     * address, and the internet services. Null when the customer is not
     * visible to the user.
     *
     * @return array{name: string, code: string, phone: ?string, address: ?string, status: CustomerStatus, areaId: int, services: list<array{id: int, code: ?string, username: string, staticIp: ?string, status: CustomerStatus, packageId: int, routerId: int, profileId: int}>}|null
     */
    public function fieldCard(int $customerId): ?array
    {
        $customer = Customer::query()->find($customerId, ['id', 'name', 'code', 'phone', 'address', 'status', 'area_id']);

        if ($customer === null) {
            return null;
        }

        $services = InternetService::query()
            ->where('customer_id', $customer->id)
            ->orderBy('id')
            ->get(['id', 'code', 'username', 'static_ip', 'status', 'billing_package_id', 'router_id', 'profile_id'])
            ->map(fn (InternetService $service): array => [
                'id' => $service->id,
                'code' => $service->code,
                'username' => $service->username,
                'staticIp' => $service->static_ip,
                'status' => CustomerStatus::from($service->status),
                'packageId' => (int) $service->billing_package_id,
                'routerId' => (int) $service->router_id,
                'profileId' => (int) $service->profile_id,
            ])
            ->all();

        return [
            'name' => $customer->name,
            'code' => $customer->code,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'status' => CustomerStatus::from($customer->status),
            'areaId' => (int) $customer->area_id,
            'services' => $services,
        ];
    }

    /**
     * Visible customers for a picker: name and code, by name.
     *
     * @return array<int, string> customer id => "Name (CODE)"
     */
    public function options(): array
    {
        return Customer::query()->orderBy('name')->get(['id', 'name', 'code'])
            ->mapWithKeys(fn (Customer $customer): array => [$customer->id => "{$customer->name} ({$customer->code})"])
            ->all();
    }
}
