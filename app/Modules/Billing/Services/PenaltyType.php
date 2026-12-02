<?php

namespace App\Modules\Billing\Services;

/**
 * Late payment penalty kinds (decision BIL-A), setting billing.penalty_type.
 */
enum PenaltyType: string
{
    /** penalty_amount rupiah, once. */
    case Fixed = 'fixed';

    /** penalty_amount rupiah for every day after the grace period. */
    case PerDay = 'per_day';

    /** penalty_amount percent of the subtotal (before tax), once. */
    case Percent = 'percent';
}
