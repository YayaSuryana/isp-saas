<?php

namespace App\Modules\Billing\Services;

/**
 * Outcome of PaymentService::record*().
 */
final readonly class PaymentResult
{
    public function __construct(
        public int $paymentId,
        public string $recorded,
        public string $outstandingAfter,
        public bool $invoicePaid,
        public bool $duplicate = false,
        public string $change = '0.00',
        public string $excess = '0.00',
    ) {}
}
