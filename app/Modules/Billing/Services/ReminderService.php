<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Jobs\SendBillingReminders;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Support\Rupiah;
use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Helpdesk\Services\BroadcastKind;
use App\Modules\Helpdesk\Services\BroadcastService;
use App\Modules\Helpdesk\Services\NotificationRecipient;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Payment reminders over WhatsApp through the broadcast path of Helpdesk
 * (decision NTF-F).
 *
 * - Daily, once per tenant after billing.reminder_time: unpaid invoices due
 *   from today to today + reminder_days_before. Key "reminder:{invoice}:due",
 *   so each invoice is reminded once, and a missed day is caught up.
 * - By hand (billing.reminder.send): the unpaid invoices of a period, at
 *   most once per invoice per day ("reminder:{invoice}:manual:{date}").
 */
class ReminderService
{
    public function __construct(
        private BroadcastService $broadcasts,
        private CustomerDirectory $customers,
        private PaymentService $payments,
        private TenantDirectory $tenants,
        private TenantContext $tenantContext,
    ) {}

    /**
     * Queues today's reminders of every tenant (or the given ones) whose
     * reminder time has come and that has not run today.
     *
     * @param  list<int>|null  $tenantIds
     * @return list<int> tenants queued
     */
    public function runDue(DateTimeInterface $now, ?array $tenantIds = null, bool $force = false): array
    {
        $queued = [];

        foreach ($tenantIds ?? $this->tenants->ids() as $tenantId) {
            $settings = BillingSettings::forTenant($tenantId);
            $local = CarbonImmutable::instance($now)->setTimezone($settings->timezone);

            if (! $force && $local->format('H:i') < $settings->reminderTime) {
                continue;
            }

            $claimed = DB::table('reminder_runs')->insertOrIgnore([
                'tenant_id' => $tenantId, 'run_date' => $local->toDateString(), 'created_at' => now(), 'updated_at' => now(),
            ]) === 1;

            if ($claimed || $force) {
                SendBillingReminders::dispatch($tenantId);
                $queued[] = $tenantId;
            }
        }

        return $queued;
    }

    /**
     * The scheduled reminders of one tenant (SendBillingReminders).
     *
     * @return int|null broadcast id, null when nobody is left to remind
     */
    public function sendDue(int $tenantId, DateTimeInterface $now): ?int
    {
        $settings = BillingSettings::forTenant($tenantId);
        $today = CarbonImmutable::instance($now)->setTimezone($settings->timezone)->startOfDay();

        return $this->tenantContext->run($tenantId, function () use ($tenantId, $settings, $today): ?int {
            $invoices = Invoice::query()
                ->where('status', InvoiceStatus::Unpaid->value)
                ->whereBetween('due_date', [$today->toDateString(), $today->addDays($settings->reminderDaysBefore)->toDateString()])
                ->orderBy('id')->get();

            return $this->broadcasts->start($tenantId, BroadcastKind::BillingReminder, $this->recipients($tenantId, $invoices->all(), fn (Invoice $invoice) => "reminder:{$invoice->id}:due", $today))?->id;
        });
    }

    /**
     * Reminders sent by hand for the given invoices (only unpaid ones).
     *
     * @param  list<int>  $invoiceIds
     */
    public function sendManual(int $tenantId, array $invoiceIds, int $userId, DateTimeInterface $now): ?int
    {
        $today = CarbonImmutable::instance($now)->setTimezone(BillingSettings::forTenant($tenantId)->timezone)->startOfDay();

        return $this->tenantContext->run($tenantId, function () use ($tenantId, $invoiceIds, $userId, $today): ?int {
            $invoices = Invoice::query()->whereKey($invoiceIds)->where('status', InvoiceStatus::Unpaid->value)->orderBy('id')->get();

            return $this->broadcasts->start(
                $tenantId, BroadcastKind::BillingReminder,
                $this->recipients($tenantId, $invoices->all(), fn (Invoice $invoice) => "reminder:{$invoice->id}:manual:{$today->format('Ymd')}", $today),
                $userId,
            )?->id;
        });
    }

    /**
     * @param  list<Invoice>  $invoices
     * @param  callable(Invoice): string  $key
     * @return iterable<NotificationRecipient>
     */
    private function recipients(int $tenantId, array $invoices, callable $key, CarbonImmutable $today): iterable
    {
        $contacts = $this->customers->summaries(array_map(fn (Invoice $invoice): int => $invoice->customer_id, $invoices));
        $tenant = $this->tenants->name($tenantId) ?? 'ISP';

        foreach ($invoices as $invoice) {
            $customer = $contacts[$invoice->customer_id] ?? ['name' => 'Pelanggan', 'phone' => null];
            $due = CarbonImmutable::parse($invoice->due_date->toDateString());
            $period = CarbonImmutable::create($invoice->period_year, $invoice->period_month, 1)->locale('id')->translatedFormat('F Y');
            $dueText = $due->locale('id')->translatedFormat('j F Y');

            yield new NotificationRecipient(
                $key($invoice),
                $customer['phone'],
                implode("\n", [
                    "Pengingat tagihan - {$tenant}",
                    "Halo {$customer['name']}, tagihan internet {$invoice->invoice_number} periode {$period} sebesar ".Rupiah::format($this->payments->outstanding($invoice)).
                        ($due->lessThan($today) ? " sudah lewat jatuh tempo {$dueText}." : " jatuh tempo {$dueText}."),
                    'Abaikan pesan ini bila sudah membayar. Terima kasih.',
                ]),
                $invoice->customer_id,
                $invoice->id,
            );
        }
    }
}
