<?php

namespace App\Modules\Customer\Services;

use DateTimeImmutable;

/**
 * An internet service that is billed (Billing, recurring invoices): active
 * or isolated, with an activation time.
 */
final readonly class BillableService
{
    public function __construct(
        public int $id,
        public int $customerId,
        public int $billingPackageId,
        public string $billingCycle,
        public CustomerStatus $status,
        public DateTimeImmutable $installedAt,
    ) {}
}
