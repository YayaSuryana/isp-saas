<?php

namespace App\Modules\Wallet\Services;

/**
 * No wallet with this id in the active tenant.
 */
class WalletNotFoundException extends WalletException
{
    public function __construct(public readonly int $walletId)
    {
        parent::__construct("Wallet {$walletId} tidak ditemukan di tenant aktif.");
    }
}
