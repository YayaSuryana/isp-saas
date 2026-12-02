<?php

namespace App\Modules\Billing\Services;

/**
 * Stored invoice states (decision BIL-E). "Overdue" is not stored: an
 * unpaid invoice is overdue when its due_date has passed.
 */
enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
}
