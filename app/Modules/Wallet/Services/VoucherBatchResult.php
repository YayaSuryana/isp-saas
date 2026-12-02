<?php

namespace App\Modules\Wallet\Services;

/**
 * A committed batch. replayed is true when the request id was already
 * processed and nothing new was created.
 */
final readonly class VoucherBatchResult
{
    public function __construct(
        public int $batchId,
        public int $qty,
        public string $totalPrice,
        public WalletTransactionResult $debit,
        public bool $replayed,
    ) {}
}
