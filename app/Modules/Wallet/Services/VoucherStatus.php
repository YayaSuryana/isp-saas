<?php

namespace App\Modules\Wallet\Services;

/**
 * Values of vouchers.status (S3.3). Validity starts at first use
 * (decision VCR-A): an unused voucher never expires.
 */
enum VoucherStatus: string
{
    case Unused = 'unused';
    case Used = 'used';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Unused => 'Belum dipakai',
            self::Used => 'Dipakai',
            self::Expired => 'Kedaluwarsa',
        };
    }
}
