<?php

namespace App\Modules\Core\Http\Controllers\Settings;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Illuminate\View\View;

/**
 * Settings landing page: the active tenant's plan and how much of the
 * Core data exists.
 */
class OverviewController
{
    public function __invoke(TenantContext $tenantContext, BranchContext $branchContext): View
    {
        return view('core::settings.overview', [
            'tenant' => Tenant::query()->findOrFail($tenantContext->id()),
            'branchCount' => Branch::query()->when($branchContext->has(), fn ($query) => $query->whereKey($branchContext->id()))->count(),
            'areaCount' => Area::query()->count(),
            'userCount' => User::query()->count(),
        ]);
    }
}
