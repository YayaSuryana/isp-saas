<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Jobs\SendBillingReminders;
use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Billing\Models\CashAccount;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Billing\Services\InvoiceStatus;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Billing\Support\Rupiah;
use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Shared\Tenancy\BranchContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Billing menu, "Tagihan & Kasir" tab (admin-kasir.png, decision PAY-J):
 * invoices of a period with paid and overdue totals, and the cashier modal
 * for holders of billing.cashier. A user bound to a branch sees invoices of
 * that branch's customers only; a user without a branch may filter by
 * branch. A user without billing.view (Reseller) is sent to the Wallet &
 * Voucher tab. "Export CSV/Excel" queues an export of the filtered list
 * (decision EXP-A).
 */
class InvoiceController
{
    public const STATUSES = ['unpaid' => 'Belum bayar', 'overdue' => 'Terlambat', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'];

    public function __construct(private CustomerDirectory $customers) {}

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->can('billing.view')) {
            return redirect()->route('billing.wallet.index');
        }

        $settings = BillingSettings::forTenant($request->user()->tenant_id);
        $today = CarbonImmutable::now($settings->timezone)->startOfDay();
        $period = preg_match('/^(\d{4})-(\d{2})$/', (string) $request->query('period'), $match) === 1 && (int) $match[2] >= 1 && (int) $match[2] <= 12
            ? CarbonImmutable::create((int) $match[1], (int) $match[2], 1, 0, 0, 0, $settings->timezone)
            : $today->startOfMonth();
        $status = array_key_exists((string) $request->query('status'), self::STATUSES) ? (string) $request->query('status') : null;
        $search = trim((string) $request->query('q'));
        $branches = app(BranchContext::class)->has() ? [] : app(LocationDirectory::class)->branches();
        $branchId = isset($branches[$request->integer('branch')]) ? $request->integer('branch') : null;

        $base = fn (): Builder => $this->visible($branchId)->where('period_year', $period->year)->where('period_month', $period->month);

        $invoices = $base()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereLike('invoice_number', "%{$search}%")
                ->orWhereIn('customer_id', $this->customers->idsMatching($search))))
            ->when($status === 'overdue', fn (Builder $query) => $query->where('status', InvoiceStatus::Unpaid->value)->where('due_date', '<', $today->toDateString()))
            ->when($status !== null && $status !== 'overdue', fn (Builder $query) => $query->where('status', $status))
            ->orderBy('invoice_number')
            ->paginate(20)
            ->withQueryString();

        $rows = $invoices->getCollection();
        $paidSums = Payment::query()->whereIn('invoice_id', $rows->pluck('id'))->where('status', PaymentService::SUCCESS)
            ->selectRaw('invoice_id, sum(amount) as paid, max(id) as last_id')->groupBy('invoice_id')->get()->keyBy('invoice_id');
        $lastPayments = Payment::query()->whereIn('id', $paidSums->pluck('last_id'))->get()->keyBy('invoice_id');
        $packageOfService = $this->customers->servicePackages($rows->pluck('internet_service_id')->all());

        return view('billing::invoices.index', [
            'invoices' => $invoices,
            'customers' => $this->customers->summaries($rows->pluck('customer_id')->all()),
            'packages' => BillingPackage::withTrashed()->whereIn('id', array_values($packageOfService))->pluck('name', 'id'),
            'packageOfService' => $packageOfService,
            'outstanding' => $rows->mapWithKeys(fn (Invoice $invoice) => [$invoice->id => $this->outstanding($invoice, (string) ($paidSums[$invoice->id]->paid ?? '0'))]),
            'lastPayments' => $lastPayments,
            'overdueDays' => $rows->mapWithKeys(fn (Invoice $invoice) => [$invoice->id => $invoice->status === InvoiceStatus::Unpaid->value
                ? max(0, (int) CarbonImmutable::parse($invoice->due_date->toDateString(), $settings->timezone)->diffInDays($today, false))
                : 0]),
            'stats' => $this->stats($base, $today),
            'cashAccounts' => $request->user()->can('billing.cashier')
                ? CashAccount::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get()
                : collect(),
            'today' => $today,
            'period' => $period,
            'periods' => collect(range(0, 11))->map(fn (int $back) => $today->startOfMonth()->subMonthsNoOverflow($back)),
            'status' => $status,
            'search' => $search,
            'unpaidCount' => $base()->where('status', InvoiceStatus::Unpaid->value)->count(),
            'branches' => $branches,
            'branchId' => $branchId,
        ]);
    }

    /**
     * @param  callable(): Builder<Invoice>  $base
     * @return array{issued: string, issuedCount: int, paid: string, paidCount: int, overdue: string, overdueCount: int}
     */
    private function stats(callable $base, CarbonImmutable $today): array
    {
        $issued = $base()->where('status', '!=', InvoiceStatus::Cancelled->value)->selectRaw('count(*) as n, coalesce(sum(total), 0) as amount')->first();
        $paid = $base()->where('status', InvoiceStatus::Paid->value)->selectRaw('count(*) as n, coalesce(sum(total), 0) as amount')->first();
        $overdue = $base()->where('status', InvoiceStatus::Unpaid->value)->where('due_date', '<', $today->toDateString())
            ->selectRaw('count(*) as n, coalesce(sum(total), 0) as amount')->first();

        return [
            'issued' => Rupiah::of((string) $issued->amount), 'issuedCount' => (int) $issued->n,
            'paid' => Rupiah::of((string) $paid->amount), 'paidCount' => (int) $paid->n,
            'overdue' => Rupiah::of((string) $overdue->amount), 'overdueCount' => (int) $overdue->n,
        ];
    }

    private function outstanding(Invoice $invoice, string $paid): string
    {
        if ($invoice->status !== InvoiceStatus::Unpaid->value) {
            return '0.00';
        }
        $left = Rupiah::subtract(Rupiah::of((string) $invoice->getRawOriginal('total')), Rupiah::of($paid));

        return bccomp($left, '0', 2) < 0 ? '0.00' : $left;
    }

    /**
     * Payment reminders by hand (billing.reminder.send, decision NTF-F): the
     * unpaid invoices of the period the user can see, sent in the background
     * through the broadcast path; at most once per invoice per day.
     */
    public function remind(Request $request): RedirectResponse
    {
        $settings = BillingSettings::forTenant($request->user()->tenant_id);
        $period = preg_match('/^(\d{4})-(\d{2})$/', (string) $request->input('period'), $match) === 1 && (int) $match[2] >= 1 && (int) $match[2] <= 12
            ? CarbonImmutable::create((int) $match[1], (int) $match[2], 1, 0, 0, 0, $settings->timezone)
            : CarbonImmutable::now($settings->timezone)->startOfMonth();

        $ids = $this->visible()->where('period_year', $period->year)->where('period_month', $period->month)
            ->where('status', InvoiceStatus::Unpaid->value)->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if ($ids === []) {
            return back()->with('status', 'Tidak ada tagihan belum lunas di periode ini.');
        }

        SendBillingReminders::dispatch($request->user()->tenant_id, $ids, $request->user()->id);

        return back()->with('status', count($ids).' pengingat WhatsApp diantrekan dan dikirim bertahap. Tagihan yang sudah diingatkan hari ini dilewati.');
    }

    /**
     * @return Builder<Invoice>
     */
    private function visible(?int $branchId = null): Builder
    {
        $visible = $this->customers->visibleQuery($branchId);

        return Invoice::query()->when($visible !== null, fn (Builder $query) => $query->whereIn('customer_id', $visible));
    }
}
