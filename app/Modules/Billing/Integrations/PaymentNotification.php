<?php

namespace App\Modules\Billing\Integrations;

use DateTimeImmutable;

/**
 * A verified webhook. (gateway, reference) matches the unique index on
 * payments, so a webhook delivered twice is recorded once.
 */
final readonly class PaymentNotification
{
    public function __construct(
        public string $gateway,
        public string $reference,
        public string $invoiceNumber,
        public PaymentStatus $status,
        public string $amount,
        public ?DateTimeImmutable $paidAt,
    ) {}
}
