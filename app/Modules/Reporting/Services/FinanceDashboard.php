<?php

namespace App\Modules\Reporting\Services;

use App\Modules\Billing\Services\FinanceReport;
use App\Modules\Billing\Services\PackageDirectory;
use App\Modules\Wallet\Services\WalletStatistics;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Finance part of the dashboard (admin-dashboard.png, decisions FIN-A to
 * FIN-E). Figures come from Billing and Wallet services; this class only
 * assembles them and keeps the result in the cache for a short time. The
 * cache key holds the tenant, the user's branch (or "all"), the period and
 * the local date, so a branch user never gets figures cached for another
 * scope.
 *
 * Revenue series: one per billing package, in package id order so each
 * package keeps its colour whatever the period; past three packages the
 * rest fold into "Paket lain"; vouchers sold to resellers last.
 */
class FinanceDashboard
{
    public const CACHE_SECONDS = 60;

    public const TREND_MONTHS = 12;

    private const MAX_PACKAGE_SERIES = 3;

    public function __construct(
        private TenantContext $tenantContext,
        private BranchContext $branchContext,
        private FinanceReport $finance,
        private WalletStatistics $wallets,
        private PackageDirectory $packages,
    ) {}

    /**
     * First day of the month asked for (Y-m), or of the current month, in
     * the tenant's billing timezone. Never later than the current month.
     */
    public function period(?string $month): CarbonImmutable
    {
        $timezone = $this->finance->settings()->timezone;
        $current = CarbonImmutable::now($timezone)->startOfMonth();

        if ($month === null || preg_match('/^(\d{4})-(\d{2})$/', $month, $match) !== 1 || (int) $match[2] < 1 || (int) $match[2] > 12) {
            return $current;
        }

        $asked = CarbonImmutable::create((int) $match[1], (int) $match[2], 1, 0, 0, 0, $timezone);

        return $asked->greaterThan($current) ? $current : $asked;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(CarbonImmutable $period): array
    {
        $branch = $this->branchContext->has() ? (string) $this->branchContext->id() : 'all';
        $today = CarbonImmutable::now($period->getTimezone())->toDateString();
        $key = "dashboard:finance:{$this->tenantContext->id()}:{$branch}:{$period->format('Y-m')}:{$today}";

        return Cache::remember($key, self::CACHE_SECONDS, fn (): array => $this->compute($period));
    }

    /**
     * @return array<string, mixed>
     */
    private function compute(CarbonImmutable $period): array
    {
        $branchId = $this->branchContext->has() ? $this->branchContext->id() : null;
        $timezone = $period->getTimezone();
        $from = $period->subMonthsNoOverflow(self::TREND_MONTHS - 1);
        $until = $period->addMonthNoOverflow();

        $byMonth = $this->finance->monthlyRevenueByPackage($from, $until);
        $vouchers = $this->wallets->monthlyVoucherSales($from, $until, $timezone, $branchId);
        $series = $this->series($byMonth);

        $months = [];

        for ($month = $from; $month->lessThan($until); $month = $month->addMonthNoOverflow()) {
            $key = $month->format('Y-m');
            $values = array_fill_keys(array_column($series, 'key'), '0.00');

            foreach ($byMonth[$key] ?? [] as $packageId => $amount) {
                $slot = $this->slotOf($packageId, $series);
                $values[$slot] = bcadd($values[$slot], $amount, 2);
            }

            $values['voucher'] = $vouchers[$key] ?? '0.00';
            $months[] = [
                'key' => $key,
                'label' => $month->locale('id')->translatedFormat('M'),
                'fullLabel' => $month->locale('id')->translatedFormat('F Y'),
                'values' => $values,
                'total' => array_reduce($values, fn (string $sum, string $value): string => bcadd($sum, $value, 2), '0.00'),
            ];
        }

        $current = end($months);

        return [
            'revenue' => $current['total'],
            'revenueByService' => $current['values'],
            'unpaid' => $this->finance->unpaid(),
            'heldBalance' => $this->wallets->heldBalance($branchId),
            'collectibility' => $this->finance->collectibility($period),
            'aging' => $this->finance->aging(),
            'series' => $series,
            'months' => $months,
        ];
    }

    /**
     * @param  array<string, array<int, string>>  $byMonth
     * @return list<array{key: string, label: string, packageIds: list<int>}>
     */
    private function series(array $byMonth): array
    {
        $packageIds = collect($byMonth)->flatMap(fn (array $packages): array => array_keys($packages))->unique()->sort()->values()->all();
        $names = $this->packages->names($packageIds);
        $series = [];

        foreach (array_slice($packageIds, 0, self::MAX_PACKAGE_SERIES) as $packageId) {
            $series[] = ['key' => "package:{$packageId}", 'label' => $names[$packageId] ?? "Paket #{$packageId}", 'packageIds' => [$packageId]];
        }

        if (count($packageIds) > self::MAX_PACKAGE_SERIES) {
            $series[] = ['key' => 'package:other', 'label' => 'Paket lain', 'packageIds' => array_slice($packageIds, self::MAX_PACKAGE_SERIES)];
        }

        $series[] = ['key' => 'voucher', 'label' => 'Voucher Hotspot', 'packageIds' => []];

        return $series;
    }

    /**
     * @param  list<array{key: string, label: string, packageIds: list<int>}>  $series
     */
    private function slotOf(int $packageId, array $series): string
    {
        foreach ($series as $item) {
            if (in_array($packageId, $item['packageIds'], true)) {
                return $item['key'];
            }
        }

        return 'package:other';
    }
}
