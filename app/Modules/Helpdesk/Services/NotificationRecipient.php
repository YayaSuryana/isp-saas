<?php

namespace App\Modules\Helpdesk\Services;

/**
 * One message of a broadcast, as another module hands it over (e.g. a
 * payment reminder from Billing). dedupKey is unique per tenant: a key that
 * was used before is left out, so nobody gets the same message twice.
 */
final readonly class NotificationRecipient
{
    public function __construct(
        public string $dedupKey,
        public ?string $phone,
        public string $body,
        public ?int $customerId = null,
        public ?int $invoiceId = null,
    ) {}
}
