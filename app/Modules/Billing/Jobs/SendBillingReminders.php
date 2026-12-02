<?php

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Services\ReminderService;
use App\Shared\Queue\AlertsOnFailure;
use App\Shared\Queue\FailureAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Hands payment reminders to the broadcast path: the scheduled ones, or
 * the given invoices when sent by hand. Idempotent (keys per invoice).
 */
class SendBillingReminders implements AlertsOnFailure, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public int $timeout = 300;

    /**
     * @param  list<int>|null  $invoiceIds  null for the scheduled reminders
     */
    public function __construct(
        public int $tenantId,
        public ?array $invoiceIds = null,
        public ?int $userId = null,
    ) {}

    public function handle(ReminderService $reminders): void
    {
        if ($this->invoiceIds === null) {
            $reminders->sendDue($this->tenantId, now());

            return;
        }

        $reminders->sendManual($this->tenantId, $this->invoiceIds, (int) $this->userId, now());
    }

    public function failureAlert(Throwable $exception): FailureAlert
    {
        return new FailureAlert(
            $this->tenantId, 'broadcast', 'Pengingat tagihan gagal disiapkan',
            'billing_reminders:'.now()->format('Ymd'), ['invoices' => $this->invoiceIds === null ? 'terjadwal' : count($this->invoiceIds).' dipilih'],
        );
    }
}
