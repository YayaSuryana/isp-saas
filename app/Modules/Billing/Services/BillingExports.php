<?php

namespace App\Modules\Billing\Services;

use App\Modules\Customer\Services\CustomerDirectory;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Rows of billing exports (decision EXP-A), read in chunks so 50 000 rows
 * never sit in memory at once. Every query names the tenant explicitly
 * (tenant_id = the active tenant) instead of relying on a model scope, and
 * a user bound to a branch only gets that branch's customers.
 *
 * Filters: period (Y-m), status (unpaid, overdue, paid, cancelled), q
 * (invoice number, customer name or code), branch (id, for users without
 * a branch).
 */
class BillingExports
{
    private const CHUNK = 5000;

    public function __construct(
        private TenantContext $tenantContext,
        private CustomerDirectory $customers,
    ) {}

    /**
     * @return list<array{label: string, type: string}> type: text, money, date
     */
    public function invoiceColumns(): array
    {
        return [
            ['label' => 'No. invoice', 'type' => 'text'], ['label' => 'Kode pelanggan', 'type' => 'text'], ['label' => 'Nama pelanggan', 'type' => 'text'],
            ['label' => 'Paket', 'type' => 'text'], ['label' => 'Periode', 'type' => 'text'], ['label' => 'Subtotal', 'type' => 'money'],
            ['label' => 'PPN', 'type' => 'money'], ['label' => 'Denda', 'type' => 'money'], ['label' => 'Diskon', 'type' => 'money'],
            ['label' => 'Total', 'type' => 'money'], ['label' => 'Terbayar', 'type' => 'money'], ['label' => 'Sisa', 'type' => 'money'],
            ['label' => 'Jatuh tempo', 'type' => 'date'], ['label' => 'Status', 'type' => 'text'], ['label' => 'Tanggal lunas', 'type' => 'date'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function invoiceCount(array $filters): int
    {
        return $this->invoiceQuery($filters)->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Generator<int, list<string|null>>
     */
    public function invoiceRows(array $filters): Generator
    {
        $settings = BillingSettings::forTenant((int) $this->tenantContext->id());
        $today = CarbonImmutable::now($settings->timezone)->toDateString();
        $paid = DB::table('payments')->selectRaw('invoice_id, sum(amount) as paid')
            ->where('tenant_id', $this->tenantContext->id())->where('status', PaymentService::SUCCESS)->groupBy('invoice_id');

        $query = $this->invoiceQuery($filters)
            ->leftJoinSub($paid, 'paid', 'paid.invoice_id', '=', 'invoices.id')
            ->leftJoinSub($this->customers->servicePackageQuery(), 'services', 'services.id', '=', 'invoices.internet_service_id')
            ->leftJoin('billing_packages', 'billing_packages.id', '=', 'services.billing_package_id')
            ->select([
                'invoices.id', 'invoices.invoice_number', 'customers.code as customer_code', 'customers.name as customer_name', 'billing_packages.name as package',
                'invoices.period_year', 'invoices.period_month', 'invoices.subtotal', 'invoices.tax', 'invoices.penalty', 'invoices.discount', 'invoices.total',
                'invoices.due_date', 'invoices.status', 'invoices.paid_at',
            ])
            ->selectRaw('coalesce(paid.paid, 0) as paid_amount');

        foreach ($query->lazyById(self::CHUNK, 'invoices.id', 'id') as $row) {
            $owed = $row->status === InvoiceStatus::Unpaid->value ? max(0, (float) $row->total - (float) $row->paid_amount) : 0;
            $status = match (true) {
                $row->status === InvoiceStatus::Paid->value => 'Lunas',
                $row->status === InvoiceStatus::Cancelled->value => 'Dibatalkan',
                $row->due_date < $today => 'Terlambat',
                default => 'Belum bayar',
            };

            yield [
                $row->invoice_number, $row->customer_code, $row->customer_name, $row->package,
                sprintf('%04d-%02d', $row->period_year, $row->period_month),
                $row->subtotal, $row->tax, $row->penalty, $row->discount, $row->total,
                number_format((float) $row->paid_amount, 2, '.', ''), number_format($owed, 2, '.', ''),
                $row->due_date, $status,
                $row->paid_at === null ? null : CarbonImmutable::parse($row->paid_at, 'UTC')->setTimezone($settings->timezone)->toDateString(),
            ];
        }
    }

    /**
     * @return list<array{label: string, type: string}>
     */
    public function paymentColumns(): array
    {
        return [
            ['label' => 'Waktu bayar', 'type' => 'text'], ['label' => 'No. invoice', 'type' => 'text'], ['label' => 'Kode pelanggan', 'type' => 'text'],
            ['label' => 'Nama pelanggan', 'type' => 'text'], ['label' => 'Paket', 'type' => 'text'], ['label' => 'Metode', 'type' => 'text'],
            ['label' => 'Referensi', 'type' => 'text'], ['label' => 'Nominal', 'type' => 'money'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paymentCount(array $filters): int
    {
        return $this->paymentQuery($filters)->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Generator<int, list<string|null>>
     */
    public function paymentRows(array $filters): Generator
    {
        $timezone = BillingSettings::forTenant((int) $this->tenantContext->id())->timezone;
        $query = $this->paymentQuery($filters)
            ->leftJoinSub($this->customers->servicePackageQuery(), 'services', 'services.id', '=', 'invoices.internet_service_id')
            ->leftJoin('billing_packages', 'billing_packages.id', '=', 'services.billing_package_id')
            ->leftJoin('cash_accounts', 'cash_accounts.id', '=', 'payments.cash_account_id')
            ->select([
                'payments.id', 'payments.paid_at', 'invoices.invoice_number', 'customers.code as customer_code', 'customers.name as customer_name',
                'billing_packages.name as package', 'payments.gateway', 'payments.payment_method', 'cash_accounts.name as cash_account',
                'payments.reference_number', 'payments.amount',
            ]);

        foreach ($query->lazyById(self::CHUNK, 'payments.id', 'id') as $row) {
            yield [
                CarbonImmutable::parse($row->paid_at, 'UTC')->setTimezone($timezone)->format('Y-m-d H:i'),
                $row->invoice_number, $row->customer_code, $row->customer_name, $row->package,
                FinanceReport::methodLabel($row->gateway, $row->payment_method, $row->cash_account),
                $row->reference_number, $row->amount,
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function invoiceQuery(array $filters): Builder
    {
        $settings = BillingSettings::forTenant((int) $this->tenantContext->id());
        $today = CarbonImmutable::now($settings->timezone)->toDateString();
        [$year, $month] = $this->period($filters);
        $status = (string) ($filters['status'] ?? '');
        $search = trim((string) ($filters['q'] ?? ''));

        return $this->scoped(DB::table('invoices'), 'invoices.customer_id', $filters)
            ->where('invoices.tenant_id', $this->tenantContext->id())
            ->whereNull('invoices.deleted_at')
            ->where('invoices.period_year', $year)
            ->where('invoices.period_month', $month)
            ->joinSub($this->customers->identityQuery(), 'customers', 'customers.id', '=', 'invoices.customer_id')
            ->when($status === 'overdue', fn (Builder $query) => $query->where('invoices.status', InvoiceStatus::Unpaid->value)->where('invoices.due_date', '<', $today))
            ->when(in_array($status, ['unpaid', 'paid', 'cancelled'], true), fn (Builder $query) => $query->where('invoices.status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereLike('invoices.invoice_number', "%{$search}%")
                ->orWhereLike('customers.name', "%{$search}%")
                ->orWhereLike('customers.code', "%{$search}%")));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function paymentQuery(array $filters): Builder
    {
        $timezone = BillingSettings::forTenant((int) $this->tenantContext->id())->timezone;
        [$year, $month] = $this->period($filters);
        $from = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $timezone);

        return $this->scoped(DB::table('payments'), 'invoices.customer_id', $filters)
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->joinSub($this->customers->identityQuery(), 'customers', 'customers.id', '=', 'invoices.customer_id')
            ->where('payments.tenant_id', $this->tenantContext->id())
            ->where('invoices.tenant_id', $this->tenantContext->id())
            ->where('payments.status', PaymentService::SUCCESS)
            ->where('payments.paid_at', '>=', $from->utc())
            ->where('payments.paid_at', '<', $from->addMonthNoOverflow()->utc());
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scoped(Builder $query, string $customerColumn, array $filters): Builder
    {
        $branch = isset($filters['branch']) && is_numeric($filters['branch']) ? (int) $filters['branch'] : null;
        $visible = $this->customers->visibleQuery($branch);

        return $query->when($visible !== null, fn (Builder $inner) => $inner->whereIn($customerColumn, $visible));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{int, int}
     */
    private function period(array $filters): array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', (string) ($filters['period'] ?? ''), $match) === 1 && (int) $match[2] >= 1 && (int) $match[2] <= 12) {
            return [(int) $match[1], (int) $match[2]];
        }

        $now = CarbonImmutable::now(BillingSettings::forTenant((int) $this->tenantContext->id())->timezone);

        return [$now->year, $now->month];
    }
}
