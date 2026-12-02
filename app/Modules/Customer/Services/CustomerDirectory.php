<?php

namespace App\Modules\Customer\Services;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Shared\Tenancy\BranchContext;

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
     * @return array<int, array{name: string, code: string, phone: ?string}>
     */
    public function summaries(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return Customer::query()
            ->whereIn('id', array_values(array_unique($customerIds)))
            ->get(['id', 'name', 'code', 'phone'])
            ->mapWithKeys(fn (Customer $customer): array => [$customer->id => ['name' => $customer->name, 'code' => $customer->code, 'phone' => $customer->phone]])
            ->all();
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
     * @return array{name: string, code: string, phone: ?string}|null
     */
    public function contact(int $customerId): ?array
    {
        $customer = Customer::query()->find($customerId, ['id', 'name', 'code', 'phone']);

        return $customer === null ? null : ['name' => $customer->name, 'code' => $customer->code, 'phone' => $customer->phone];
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
}
