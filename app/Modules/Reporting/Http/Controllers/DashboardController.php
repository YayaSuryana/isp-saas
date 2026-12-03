<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Modules\Billing\Services\FinanceReport;
use App\Modules\Billing\Services\PackageDirectory;
use App\Modules\Core\Services\CoreSummary;
use App\Modules\Core\Services\SystemAlerts;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Customer\Services\CustomerStatistics;
use App\Modules\Customer\Services\CustomerStatus;
use App\Modules\Reporting\Services\FinanceDashboard;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard. Finance figures for users with billing.view
 * (admin-dashboard.png, decisions FIN-A to FIN-E), customer counts for
 * users with customer.view (S2.7), Core shortcuts for users with
 * core.view, open NOC alerts for users with core.alerts.manage.
 */
class DashboardController
{
    public function __invoke(Request $request, CoreSummary $coreSummary, CustomerStatistics $customerStatistics, SystemAlerts $alerts): View
    {
        $user = $request->user();

        return view('reporting::dashboard', [
            'finance' => $user->can('billing.view') ? $this->finance($request) : null,
            'customers' => $user->can('customer.view') ? $this->customerSummary($coreSummary, $customerStatistics) : null,
            'core' => $user->can('core.view') ? $coreSummary->counts() : null,
            'openAlerts' => $user->can('core.alerts.manage') ? $alerts->openCount() : 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function finance(Request $request): array
    {
        $dashboard = app(FinanceDashboard::class);
        $period = $dashboard->period($request->query('period'));
        $page = max(1, $request->integer('page', 1));
        $perPage = 10;
        $recent = app(FinanceReport::class)->recentPayments($period, $period->addMonthNoOverflow(), $perPage, ($page - 1) * $perPage);
        $serviceIds = array_column($recent['rows'], 'serviceId');
        $customers = app(CustomerDirectory::class);
        $packageOfService = $customers->servicePackages($serviceIds);
        $current = CarbonImmutable::now($period->getTimezone())->startOfMonth();

        return [
            'period' => $period,
            'periods' => collect(range(0, 11))->map(fn (int $back) => $current->subMonthsNoOverflow($back))->all(),
            'summary' => $dashboard->summary($period),
            'recent' => $recent['rows'],
            'recentTotal' => $recent['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($recent['total'] / $perPage)),
            'customers' => $customers->summaries(array_column($recent['rows'], 'customerId')),
            'packageOfService' => $packageOfService,
            'packageNames' => app(PackageDirectory::class)->names(array_values(array_unique($packageOfService))),
            'timezone' => $period->getTimezone(),
        ];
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
