<?php

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Services\BillingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Daily billing of one tenant: create this period's invoices, then
 * recompute late penalties. Both steps are idempotent, so a retry or a
 * second run the same day changes nothing.
 */
class RunBillingCycle implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public int $timeout = 600;

    public int $uniqueFor = 3600;

    public function __construct(public int $tenantId) {}

    public function uniqueId(): string
    {
        return (string) $this->tenantId;
    }

    /**
     * @return array{invoices: array{created: int, existing: int, skipped: int}, penalties: array{checked: int, changed: int}}
     */
    public function handle(BillingService $billing): array
    {
        $now = now();
        $result = [
            'invoices' => $billing->generateInvoices($this->tenantId, $now),
            'penalties' => $billing->applyPenalties($this->tenantId, $now),
        ];

        Log::info('Siklus tagihan harian selesai.', ['tenant_id' => $this->tenantId, ...$result]);

        return $result;
    }
}
