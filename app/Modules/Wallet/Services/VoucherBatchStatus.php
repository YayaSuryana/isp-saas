<?php

namespace App\Modules\Wallet\Services;

/**
 * Progress of a batch request, kept in the cache (voucher_batches has no
 * status column and only exists once the batch is complete).
 */
enum VoucherBatchStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Done = 'done';
    case Failed = 'failed';
}
