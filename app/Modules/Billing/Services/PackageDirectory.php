<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\BillingPackage;

/**
 * Billing packages of the active tenant for other modules' forms.
 */
class PackageDirectory
{
    /**
     * @return list<array{id: int, name: string, price: string, category: string}>
     */
    public function all(): array
    {
        return BillingPackage::query()->orderBy('price')->get(['id', 'name', 'price', 'category'])
            ->map(fn (BillingPackage $package): array => ['id' => $package->id, 'name' => $package->name, 'price' => (string) $package->getRawOriginal('price'), 'category' => $package->category])
            ->all();
    }

    public function exists(int $packageId): bool
    {
        return BillingPackage::query()->whereKey($packageId)->exists();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string> package id => name
     */
    public function names(array $ids): array
    {
        return BillingPackage::query()->whereKey($ids)->pluck('name', 'id')->all();
    }
}
