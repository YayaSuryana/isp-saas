<?php

namespace App\Modules\Wallet\Services;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A voucher batch was committed. Network provisions its vouchers to RADIUS.
 */
final class VoucherBatchGenerated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $batchId,
    ) {}
}
