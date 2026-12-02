<?php

namespace App\Modules\Wallet\Services;

/**
 * One wallet whose balance does not match its ledger.
 */
final readonly class WalletDiscrepancy
{
    public function __construct(
        public int $tenantId,
        public int $walletId,
        public string $walletCode,
        public string $balance,
        public string $ledgerTotal,
        public ?string $lastBalanceAfter,
        public string $reason,
    ) {}

    /**
     * balance − ledger total.
     */
    public function difference(): string
    {
        return bcsub($this->balance, $this->ledgerTotal, 2);
    }
}
