<?php

namespace App\Modules\Wallet\Services;

/**
 * The idempotency key was already used for a different wallet, type, or
 * amount (decision WLT-A). A real retry sends the same values.
 */
class IdempotencyConflictException extends WalletException
{
    public function __construct(public readonly string $idempotencyKey)
    {
        parent::__construct("Kunci idempotensi \"{$idempotencyKey}\" sudah dipakai untuk transaksi wallet lain.");
    }
}
