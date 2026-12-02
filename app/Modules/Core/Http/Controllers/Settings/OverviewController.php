<?php

namespace App\Modules\Core\Http\Controllers\Settings;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Services\CoreSummary;
use App\Shared\Tenancy\TenantContext;
use Illuminate\View\View;

/**
 * Settings landing page: the active tenant's plan and how much of the
 * Core data exists.
 */
class OverviewController
{
    public function __invoke(TenantContext $tenantContext, CoreSummary $coreSummary): View
    {
        $counts = $coreSummary->counts();

        return view('core::settings.overview', [
            'tenant' => Tenant::query()->findOrFail($tenantContext->id()),
            'branchCount' => $counts['branches'],
            'areaCount' => $counts['areas'],
            'activeUserCount' => $counts['activeUsers'],
            'settingCount' => $counts['settings'],
        ]);
    }
}
