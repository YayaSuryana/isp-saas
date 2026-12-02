<?php

namespace App\Modules\Wallet\Services;

/**
 * A debit larger than the balance. There is no credit limit (KAK Modul 4,
 * docs/schema.md decision 21), so the debit is refused as a whole.
 */
class InsufficientBalanceException extends WalletException
{
    public function __construct(
        public readonly int $walletId,
        public readonly string $balance,
        public readonly string $amount,
    ) {
        parent::__construct(sprintf(
            'Saldo wallet tidak cukup: saldo %s, debit %s.',
            self::rupiah($balance), self::rupiah($amount),
        ));
    }
}
