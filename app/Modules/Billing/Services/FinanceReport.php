<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Support\Rupiah;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Finance figures of the active tenant for the dashboard (decisions FIN-A
 * to FIN-C), as SQL aggregates over invoices and payments. A user bound to
 * a branch only counts the customers of that branch. Dates follow the
 * tenant's billing timezone.
 *
 * - Revenue: successful invoice payments by payment date (FIN-A).
 * - Collectibility: paid ÷ billed for the invoices of a period, cancelled
 *   left out, each invoice counted at most up to its total (FIN-B).
 * - Aging: outstanding amount of unpaid invoices today, by days past due
 *   against billing.isolation_grace_days (FIN-C).
 */
class FinanceReport
{
    private ?BillingSettings $settings = null;

    public function __construct(
        private TenantContext $tenantContext,
        private CustomerDirectory $customers,
    ) {}

    /**
     * Read once per instance (one dashboard request or export).
     */
    public function settings(): BillingSettings
    {
        return $this->settings ??= BillingSettings::forTenant((int) $this->tenantContext->id());
    }

    /**
     * Revenue per billing package (package id => amount) between two
     * instants, end excluded.
     *
     * @return array<int, string>
     */
    public function revenueByPackage(CarbonImmutable $from, CarbonImmutable $until): array
    {
        return $this->payments()
            ->joinSub($this->customers->servicePackageQuery(), 'services', 'services.id', '=', 'invoices.internet_service_id')
            ->where('payments.paid_at', '>=', $from->utc())
            ->where('payments.paid_at', '<', $until->utc())
            ->groupBy('services.billing_package_id')
            ->selectRaw('services.billing_package_id as package_id, sum(payments.amount) as amount')
            ->pluck('amount', 'package_id')
            ->map(fn ($amount): string => Rupiah::of((string) $amount))
            ->all();
    }

    /**
     * Revenue per month (Y-m) and package between two instants.
     *
     * @return array<string, array<int, string>>
     */
    public function monthlyRevenueByPackage(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $zone = $this->settings()->timezone->getName();
        $rows = $this->payments()
            ->joinSub($this->customers->servicePackageQuery(), 'services', 'services.id', '=', 'invoices.internet_service_id')
            ->where('payments.paid_at', '>=', $from->utc())
            ->where('payments.paid_at', '<', $until->utc())
            ->groupByRaw('1, 2')
            ->selectRaw("to_char(payments.paid_at at time zone 'UTC' at time zone ?, 'YYYY-MM') as month, services.billing_package_id as package_id, sum(payments.amount) as amount", [$zone])
            ->get();

        $months = [];

        foreach ($rows as $row) {
            $months[$row->month][(int) $row->package_id] = Rupiah::of((string) $row->amount);
        }

        return $months;
    }

    /**
     * Unpaid invoices today, any period: count and amount still owed.
     *
     * @return array{amount: string, count: int}
     */
    public function unpaid(): array
    {
        $row = DB::query()->fromSub($this->owed(), 'owed')->selectRaw('count(*) as n, coalesce(sum(owed), 0) as amount')->first();

        return ['amount' => Rupiah::of((string) $row->amount), 'count' => (int) $row->n];
    }

    /**
     * @return array{billed: string, paid: string, percent: ?float, invoices: int, averageDaysToPay: ?float}
     */
    public function collectibility(CarbonImmutable $period): array
    {
        $paid = DB::table('payments')
            ->selectRaw('invoice_id, sum(amount) as paid')
            ->where('tenant_id', $this->tenantContext->id())
            ->where('status', PaymentService::SUCCESS)
            ->groupBy('invoice_id');

        $row = $this->invoices()
            ->where('invoices.period_year', $period->year)
            ->where('invoices.period_month', $period->month)
            ->where('invoices.status', '!=', InvoiceStatus::Cancelled->value)
            ->leftJoinSub($paid, 'paid', 'paid.invoice_id', '=', 'invoices.id')
            ->selectRaw('count(*) as n, coalesce(sum(invoices.total), 0) as billed')
            ->selectRaw('coalesce(sum(least(coalesce(paid.paid, 0), invoices.total)), 0) as paid')
            ->selectRaw("avg(extract(epoch from (invoices.paid_at - invoices.created_at)) / 86400) filter (where invoices.status = 'paid' and invoices.paid_at is not null) as days")
            ->first();

        $billed = Rupiah::of((string) $row->billed);
        $paidAmount = Rupiah::of((string) $row->paid);

        return [
            'billed' => $billed,
            'paid' => $paidAmount,
            'percent' => bccomp($billed, '0', 2) > 0 ? round((float) bcdiv(bcmul($paidAmount, '100', 4), $billed, 4), 1) : null,
            'invoices' => (int) $row->n,
            'averageDaysToPay' => $row->days === null ? null : round((float) $row->days, 1),
        ];
    }

    /**
     * Outstanding amount of unpaid invoices today by days past due:
     * current (not yet due), grace (due, within isolation_grace_days),
     * overdue (past that), with the number of customers in each and the
     * services isolated now.
     *
     * @return array{current: array{amount: string, customers: int}, grace: array{amount: string, customers: int}, overdue: array{amount: string, customers: int}, isolated: int, graceDays: int}
     */
    public function aging(): array
    {
        $settings = $this->settings();
        $today = CarbonImmutable::now($settings->timezone)->toDateString();
        $grace = $settings->isolationGraceDays;

        $rows = DB::query()->fromSub($this->owed(), 'owed')
            ->selectRaw(<<<'SQL'
                case when due_date >= ?::date then 'current' when ?::date - due_date <= ? then 'grace' else 'overdue' end as bucket,
                coalesce(sum(owed), 0) as amount, count(distinct customer_id) as customers
                SQL, [$today, $today, $grace])
            ->groupBy('bucket')
            ->get()
            ->keyBy('bucket');

        $isolated = DB::table('service_isolations')
            ->where('tenant_id', $this->tenantContext->id())
            ->whereNull('restored_at')
            ->when($this->customers->visibleQuery(), fn (Builder $query, Builder $visible) => $query->whereIn('customer_id', $visible))
            ->count();

        $bucket = fn (string $name): array => [
            'amount' => Rupiah::of((string) ($rows[$name]->amount ?? '0')),
            'customers' => (int) ($rows[$name]->customers ?? 0),
        ];

        return ['current' => $bucket('current'), 'grace' => $bucket('grace'), 'overdue' => $bucket('overdue'), 'isolated' => $isolated, 'graceDays' => $grace];
    }

    /**
     * Latest successful payments, newest first.
     *
     * @return array{rows: list<array{id: int, paidAt: CarbonImmutable, invoiceNumber: string, customerId: int, serviceId: int, method: string, amount: string}>, total: int}
     */
    public function recentPayments(CarbonImmutable $from, CarbonImmutable $until, int $limit, int $offset = 0): array
    {
        $base = $this->payments()
            ->where('payments.paid_at', '>=', $from->utc())
            ->where('payments.paid_at', '<', $until->utc());

        $rows = (clone $base)
            ->leftJoin('cash_accounts', 'cash_accounts.id', '=', 'payments.cash_account_id')
            ->orderByDesc('payments.paid_at')
            ->orderByDesc('payments.id')
            ->limit($limit)
            ->offset($offset)
            ->get(['payments.id', 'payments.paid_at', 'payments.amount', 'payments.gateway', 'payments.payment_method', 'invoices.invoice_number', 'invoices.customer_id', 'invoices.internet_service_id', 'cash_accounts.name as cash_account']);

        return [
            'rows' => $rows->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'paidAt' => CarbonImmutable::parse($row->paid_at, 'UTC'),
                'invoiceNumber' => $row->invoice_number,
                'customerId' => (int) $row->customer_id,
                'serviceId' => (int) $row->internet_service_id,
                'method' => self::methodLabel($row->gateway, $row->payment_method, $row->cash_account),
                'amount' => Rupiah::of((string) $row->amount),
            ])->all(),
            'total' => $base->count(),
        ];
    }

    public static function methodLabel(string $gateway, ?string $method, ?string $cashAccount): string
    {
        if ($gateway === PaymentService::MANUAL) {
            return 'Kasir · '.($cashAccount ?? 'Kas');
        }

        return 'Online · '.ucfirst($gateway).($method && $method !== $gateway ? ' · '.str_replace('_', ' ', $method) : '');
    }

    /**
     * Invoices of the active tenant the user may see.
     */
    private function invoices(): Builder
    {
        return DB::table('invoices')
            ->where('invoices.tenant_id', $this->tenantContext->id())
            ->whereNull('invoices.deleted_at')
            ->when($this->customers->visibleQuery(), fn (Builder $query, Builder $visible) => $query->whereIn('invoices.customer_id', $visible));
    }

    /**
     * Successful payments of the visible invoices.
     */
    private function payments(): Builder
    {
        return DB::table('payments')
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->where('payments.tenant_id', $this->tenantContext->id())
            ->where('payments.status', PaymentService::SUCCESS)
            ->whereNotNull('payments.paid_at')
            ->whereNull('invoices.deleted_at')
            ->when($this->customers->visibleQuery(), fn (Builder $query, Builder $visible) => $query->whereIn('invoices.customer_id', $visible));
    }

    /**
     * Unpaid invoices with the amount still owed (total minus successful
     * payments), only those with something left.
     */
    private function owed(): Builder
    {
        $paid = DB::table('payments')
            ->selectRaw('invoice_id, sum(amount) as paid')
            ->where('tenant_id', $this->tenantContext->id())
            ->where('status', PaymentService::SUCCESS)
            ->groupBy('invoice_id');

        return $this->invoices()
            ->where('invoices.status', InvoiceStatus::Unpaid->value)
            ->leftJoinSub($paid, 'paid', 'paid.invoice_id', '=', 'invoices.id')
            ->whereRaw('invoices.total - coalesce(paid.paid, 0) > 0')
            ->select(['invoices.id', 'invoices.customer_id', 'invoices.due_date'])
            ->selectRaw('invoices.total - coalesce(paid.paid, 0) as owed');
    }
}
