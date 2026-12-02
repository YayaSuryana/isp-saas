<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\User;
use App\Shared\Tenancy\BranchContext;

/**
 * Counts of the active tenant's Core data, for the dashboard and the
 * settings overview. A user tied to a branch only counts that branch.
 */
class CoreSummary
{
    public function __construct(private BranchContext $branchContext) {}

    /**
     * @return array{branches: int, areas: int, activeUsers: int, settings: int}
     */
    public function counts(): array
    {
        return [
            'branches' => Branch::query()
                ->when($this->branchContext->has(), fn ($query) => $query->whereKey($this->branchContext->id()))
                ->count(),
            'areas' => Area::query()->count(),
            'activeUsers' => User::query()->where('is_active', true)->count(),
            'settings' => Setting::query()->count(),
        ];
    }

    /**
     * Names of the branches the user may see, for labelling counts that
     * other modules group by branch_id.
     *
     * @return array<int, string> branch id => name, ordered by name
     */
    public function branchNames(): array
    {
        return Branch::query()
            ->when($this->branchContext->has(), fn ($query) => $query->whereKey($this->branchContext->id()))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
