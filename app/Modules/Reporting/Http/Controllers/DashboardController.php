<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Modules\Core\Services\CoreSummary;
use App\Modules\Core\Services\SystemAlerts;
use App\Modules\Customer\Services\CustomerStatistics;
use App\Modules\Customer\Services\CustomerStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard. Customer counts for users with customer.view (S2.7), Core
 * shortcuts for users with core.view, open NOC alerts for users with
 * core.alerts.manage. Billing and Wallet figures stay
 * empty until those modules exist.
 */
class DashboardController
{
    public function __invoke(Request $request, CoreSummary $coreSummary, CustomerStatistics $customerStatistics, SystemAlerts $alerts): View
    {
        $user = $request->user();

        return view('reporting::dashboard', [
            'customers' => $user->can('customer.view') ? $this->customerSummary($coreSummary, $customerStatistics) : null,
            'core' => $user->can('core.view') ? $coreSummary->counts() : null,
            'openAlerts' => $user->can('core.alerts.manage') ? $alerts->openCount() : 0,
        ]);
    }

    /**
     * @return array{total: int, byStatus: list<array{status: CustomerStatus, count: int}>, byBranch: list<array{name: string, count: int}>}
     */
    private function customerSummary(CoreSummary $coreSummary, CustomerStatistics $customerStatistics): array
    {
        $byStatus = $customerStatistics->countByStatus();
        $byBranchId = $customerStatistics->countByBranch();

        return [
            'total' => array_sum($byStatus),
            'byStatus' => array_map(
                fn (CustomerStatus $status): array => ['status' => $status, 'count' => $byStatus[$status->value]],
                CustomerStatus::cases(),
            ),
            'byBranch' => collect($coreSummary->branchNames())
                ->map(fn (string $name, int $branchId): array => ['name' => $name, 'count' => $byBranchId[$branchId] ?? 0])
                ->values()
                ->all(),
        ];
    }
}
