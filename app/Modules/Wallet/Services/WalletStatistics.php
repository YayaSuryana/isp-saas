<?php

namespace App\Modules\Wallet\Services;

use App\Modules\Core\Services\UserDirectory;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Wallet figures for the finance dashboard. Reseller deposits are money
 * held for resellers, not revenue; selling a voucher batch is revenue
 * (decision FIN-A). reseller_wallets has no branch: with a branch, only the
 * wallets and batches of reseller accounts bound to that branch count
 * (FIN-D).
 */
class WalletStatistics
{
    public function __construct(
        private TenantContext $tenantContext,
        private UserDirectory $users,
    ) {}

    public function heldBalance(?int $branchId): string
    {
        $sum = DB::table('reseller_wallets')
            ->where('tenant_id', $this->tenantContext->id())
            ->when($branchId !== null, fn (Builder $query) => $query->whereIn('user_id', $this->users->idsInBranch($branchId)))
            ->sum('balance');

        return bcadd((string) ($sum ?? '0'), '0', 2);
    }

    /**
     * Voucher batch sales per month (Y-m) between two instants.
     *
     * @return array<string, string>
     */
    public function monthlyVoucherSales(CarbonImmutable $from, CarbonImmutable $until, DateTimeZone $timezone, ?int $branchId): array
    {
        return DB::table('voucher_batches')
            ->where('tenant_id', $this->tenantContext->id())
            ->where('created_at', '>=', $from->utc())
            ->where('created_at', '<', $until->utc())
            ->when($branchId !== null, fn (Builder $query) => $query->whereIn('user_id', $this->users->idsInBranch($branchId)))
            ->groupByRaw('1')
            ->selectRaw("to_char(created_at at time zone 'UTC' at time zone ?, 'YYYY-MM') as month, sum(total_price) as amount", [$timezone->getName()])
            ->pluck('amount', 'month')
            ->map(fn ($amount): string => bcadd((string) $amount, '0', 2))
            ->all();
    }
}
