<?php

namespace App\Modules\Wallet\Services;

/**
 * The batch request cannot be processed (unknown profile, reseller without
 * a wallet). Not retried.
 */
class VoucherBatchException extends WalletException
{
    public static function profileNotFound(int $profileId): self
    {
        return new self("Profil hotspot {$profileId} tidak ditemukan di tenant aktif.");
    }

    public static function resellerHasNoWallet(int $userId): self
    {
        return new self("Pengguna {$userId} tidak punya wallet reseller.");
    }
}
