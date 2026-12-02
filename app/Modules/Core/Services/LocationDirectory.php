<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;

/**
 * Branches and areas of the active tenant for other modules' forms. The
 * branch scope applies: a user tied to a branch only gets that branch.
 */
class LocationDirectory
{
    /**
     * @return array<int, string> branch id => name, active branches by name
     */
    public function branches(): array
    {
        return Branch::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * @return list<array{id: int, name: string, branchId: int}>
     */
    public function areas(): array
    {
        return Area::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'branch_id'])
            ->map(fn (Area $area): array => ['id' => $area->id, 'name' => $area->name, 'branchId' => $area->branch_id])
            ->all();
    }

    public function areaInBranch(int $areaId, int $branchId): bool
    {
        return Area::query()->whereKey($areaId)->where('branch_id', $branchId)->where('is_active', true)->exists();
    }

    public function areaName(int $areaId): ?string
    {
        return Area::query()->whereKey($areaId)->value('name');
    }
}
