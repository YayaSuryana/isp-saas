<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Support\Rupiah;
use App\Modules\Customer\Services\BillableService;
use App\Modules\Customer\Services\InternetServiceDirectory;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Recurring invoices with prorate, tax, and late penalties (KAK Modul 6;
 * decisions BIL-A to BIL-H in PROGRESS.md).
 *
 * - Prepaid, calendar month: every billable service gets one invoice per
 *   month. The month of activation is prorated from the activation day.
 *   A service activated last month without an invoice for it gets that
 *   prorated invoice too, so an activation on the last day is not missed.
 * - subtotal = price, or price × active days ÷ days in month (half up);
 *   tax = subtotal × tax_percentage ÷ 100 (rounded down);
 *   total = subtotal + tax + penalty − discount.
 * - Due date: due_day of the period's month, but never earlier than
 *   first_invoice_due_days after issue.
 * - Idempotent: unique (internet_service_id, period_year, period_month),
 *   numbers drawn under a transaction advisory lock per tenant and period
 *   (hashtext of "invoice-number:{tenant}:{YYYYMM}").
 * - Penalties are recomputed from the rules every run, never added on top,
 *   and only for unpaid invoices.
 */
class BillingService
{
    public function __construct(
        private InternetServiceDirectory $services,
        private TenantContext $tenantContext,
    ) {}

    /**
     * @return array{created: int, existing: int, skipped: int}
     */
    public function generateInvoices(int $tenantId, DateTimeInterface $now): array
    {
        $settings = BillingSettings::forTenant($tenantId);
        $today = CarbonImmutable::instance($now)->setTimezone($settings->timezone)->startOfDay();

        return $this->tenantContext->run($tenantId, function () use ($tenantId, $settings, $today): array {
            $packages = BillingPackage::withTrashed()->get()->keyBy('id');
            $result = ['created' => 0, 'existing' => 0, 'skipped' => 0];

            foreach ($this->services->billable() as $service) {
                $package = $packages->get($service->billingPackageId);

                if ($service->billingCycle !== 'monthly' || $package === null) {
                    $result['skipped']++;
                    Log::warning('Layanan dilewati saat membuat invoice.', [
                        'tenant_id' => $tenantId, 'internet_service_id' => $service->id,
                        'reason' => $package === null ? 'paket tidak ditemukan' : "billing_cycle {$service->billingCycle} belum didukung",
                    ]);

                    continue;
                }

                foreach ($this->periodsToBill($service, $settings, $today) as $periodStart) {
                    $created = $this->createInvoice($tenantId, $service, $package, $settings, $periodStart, $today);
                    $result[$created ? 'created' : 'existing']++;
                }
            }

            return $result;
        });
    }

    /**
     * @return array{checked: int, changed: int}
     */
    public function applyPenalties(int $tenantId, DateTimeInterface $now): array
    {
        $settings = BillingSettings::forTenant($tenantId);
        $today = CarbonImmutable::instance($now)->setTimezone($settings->timezone)->startOfDay();

        return $this->tenantContext->run($tenantId, function () use ($settings, $today): array {
            $result = ['checked' => 0, 'changed' => 0];

            $invoices = Invoice::query()
                ->where('status', InvoiceStatus::Unpaid->value)
                ->where(fn ($query) => $query->where('due_date', '<', $today->toDateString())->orWhere('penalty', '>', 0))
                ->orderBy('id')
                ->cursor();

            foreach ($invoices as $invoice) {
                $result['checked']++;
                $penalty = $this->penaltyFor($invoice, $settings, $today);

                if (bccomp($penalty, Rupiah::of((string) $invoice->getRawOriginal('penalty')), 2) === 0) {
                    continue;
                }

                DB::transaction(function () use ($invoice, $penalty): void {
                    $locked = Invoice::query()->lockForUpdate()->find($invoice->id);

                    if ($locked === null || $locked->status !== InvoiceStatus::Unpaid->value) {
                        return;
                    }

                    $locked->update([
                        'penalty' => $penalty,
                        'total' => self::total(
                            Rupiah::of((string) $locked->getRawOriginal('subtotal')),
                            Rupiah::of((string) $locked->getRawOriginal('tax')),
                            $penalty,
                            Rupiah::of((string) $locked->getRawOriginal('discount')),
                        ),
                    ]);
                });
                $result['changed']++;
            }

            return $result;
        });
    }

    /**
     * Penalty for an unpaid invoice on the given day (decision BIL-A).
     */
    public function penaltyFor(Invoice $invoice, BillingSettings $settings, CarbonImmutable $today): string
    {
        if (! Rupiah::isPositive($settings->penaltyAmount)) {
            return '0.00';
        }

        $graceEnds = CarbonImmutable::parse($invoice->due_date->toDateString(), $settings->timezone)->addDays($settings->penaltyGraceDays);
        $daysLate = (int) $graceEnds->diffInDays($today, false);

        if ($daysLate <= 0) {
            return '0.00';
        }

        $penalty = match ($settings->penaltyType) {
            PenaltyType::Fixed => $settings->penaltyAmount,
            PenaltyType::PerDay => Rupiah::multiply($settings->penaltyAmount, $daysLate),
            PenaltyType::Percent => Rupiah::percentRoundedHalfUp(Rupiah::of((string) $invoice->getRawOriginal('subtotal')), $settings->penaltyAmount),
        };

        return Rupiah::isPositive($settings->penaltyMax) ? Rupiah::min($penalty, $settings->penaltyMax) : $penalty;
    }

    public static function total(string $subtotal, string $tax, string $penalty, string $discount): string
    {
        return Rupiah::subtract(Rupiah::add($subtotal, $tax, $penalty), $discount);
    }

    /**
     * First days of the months to bill: this month, and last month when the
     * service was activated then.
     *
     * @return list<CarbonImmutable>
     */
    private function periodsToBill(BillableService $service, BillingSettings $settings, CarbonImmutable $today): array
    {
        $activated = CarbonImmutable::instance($service->installedAt)->setTimezone($settings->timezone)->startOfDay();
        $thisMonth = $today->startOfMonth();
        $lastMonth = $thisMonth->subMonthNoOverflow();

        if ($activated->greaterThan($today)) {
            return [];
        }

        return $activated->greaterThanOrEqualTo($lastMonth) && $activated->lessThan($thisMonth)
            ? [$lastMonth, $thisMonth]
            : [$thisMonth];
    }

    /**
     * @return bool true when created, false when the period already had one
     */
    private function createInvoice(int $tenantId, BillableService $service, BillingPackage $package, BillingSettings $settings, CarbonImmutable $periodStart, CarbonImmutable $today): bool
    {
        $periodEnd = $periodStart->endOfMonth()->startOfDay();
        $activated = CarbonImmutable::instance($service->installedAt)->setTimezone($settings->timezone)->startOfDay();
        $billedFrom = $activated->greaterThan($periodStart) ? $activated : $periodStart;
        $daysInMonth = $periodStart->daysInMonth;
        $days = (int) $billedFrom->diffInDays($periodEnd) + 1;

        $price = Rupiah::of((string) $package->getRawOriginal('price'));
        $subtotal = $days === $daysInMonth ? $price : Rupiah::prorate($price, $days, $daysInMonth);
        $tax = Rupiah::percentRoundedDown($subtotal, Rupiah::of((string) ($package->getRawOriginal('tax_percentage') ?? '0')));

        $standardDue = $periodStart->setDay(min($settings->dueDay, $daysInMonth));
        $earliestDue = $today->addDays($settings->firstInvoiceDueDays);
        $dueDate = $standardDue->greaterThan($earliestDue) ? $standardDue : $earliestDue;

        return DB::transaction(function () use ($tenantId, $service, $periodStart, $periodEnd, $billedFrom, $subtotal, $tax, $dueDate): bool {
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ["invoice-number:{$tenantId}:{$periodStart->format('Ym')}"]);

            $exists = DB::table('invoices')
                ->where('internet_service_id', $service->id)
                ->where('period_year', $periodStart->year)
                ->where('period_month', $periodStart->month)
                ->exists();

            if ($exists) {
                return false;
            }

            Invoice::query()->create([
                'tenant_id' => $tenantId,
                'customer_id' => $service->customerId,
                'internet_service_id' => $service->id,
                'invoice_number' => $this->nextNumber($tenantId, $periodStart),
                'period_month' => $periodStart->month,
                'period_year' => $periodStart->year,
                'period_start' => $billedFrom->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => '0.00',
                'penalty' => '0.00',
                'total' => self::total($subtotal, $tax, '0.00', '0.00'),
                'status' => InvoiceStatus::Unpaid->value,
                'due_date' => $dueDate->toDateString(),
            ]);

            return true;
        });
    }

    /**
     * INV-YYYYMM-00001, counting per tenant and period (decision BIL-E).
     * Called under the period's advisory lock.
     */
    private function nextNumber(int $tenantId, CarbonImmutable $periodStart): string
    {
        $prefix = 'INV-'.$periodStart->format('Ym').'-';

        $last = DB::table('invoices')
            ->where('tenant_id', $tenantId)
            ->where('invoice_number', 'like', $prefix.'%')
            ->max('invoice_number');

        $next = $last === null ? 1 : (int) substr((string) $last, strlen($prefix)) + 1;

        return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
