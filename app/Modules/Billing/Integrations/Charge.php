<?php

namespace App\Modules\Billing\Integrations;

use DateTimeImmutable;

/**
 * reference is the gateway's id for the payment (payments.reference_number).
 */
final readonly class Charge
{
    public function __construct(
        public string $gateway,
        public string $reference,
        public string $invoiceNumber,
        public string $amount,
        public string $paymentUrl,
        public DateTimeImmutable $expiresAt,
    ) {}
}
