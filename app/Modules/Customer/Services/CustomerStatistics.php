<?php

namespace App\Modules\Customer\Services;

use App\Modules\Customer\Models\Customer;

/**
 * Customer counts of the active tenant for the dashboard. The model's
 * branch scope applies, so a user tied to a branch only counts that branch.
 * Soft-deleted customers are not counted.
 */
class CustomerStatistics
{
    /**
     * Every status, including those with no customers.
     *
     * @return array<string, int> status value => count
     */
    public function countByStatus(): array
    {
        $counts = Customer::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(CustomerStatus::cases())
            ->mapWithKeys(fn (CustomerStatus $status): array => [$status->value => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }

    /**
     * @return array<int, int> branch id => count, only branches with customers
     */
    public function countByBranch(): array
    {
        return Customer::query()
            ->selectRaw('branch_id, count(*) as total')
            ->groupBy('branch_id')
            ->pluck('total', 'branch_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }
}
