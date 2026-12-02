<?php

namespace App\Modules\Billing\Services;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * An invoice became paid. Dispatched once, after the payment that settled
 * it was committed (PaymentService). Listeners (e.g. reopening an isolated
 * service) live in their own modules.
 */
final class InvoicePaid
{
    use Dispatchable;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $invoiceId,
        public readonly int $customerId,
        public readonly int $internetServiceId,
        public readonly int $paymentId,
    ) {}
}
