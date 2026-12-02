<?php

namespace App\Modules\Wallet\Services;

use DateTimeImmutable;

/**
 * One ledger row as returned to callers (decision WLT-D). replayed is true
 * when the idempotency key was already used and nothing changed now.
 */
final readonly class WalletTransactionResult
{
    public function __construct(
        public int $id,
        public string $code,
        public int $walletId,
        public WalletTransactionType $type,
        public string $amount,
        public string $balanceAfter,
        public string $idempotencyKey,
        public bool $replayed,
        public DateTimeImmutable $createdAt,
    ) {}
}
