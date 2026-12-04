<?php

namespace App\Modules\Billing\Services;

use Carbon\CarbonImmutable;

/**
 * One payment of the customer, for the portal history and receipts.
 */
final readonly class PortalPayment
{
    public function __construct(
        public int $id,
        public int $invoiceId,
        public string $invoiceNumber,
        public string $amount,
        public string $method,
        public CarbonImmutable $paidAt,
    ) {}
}
