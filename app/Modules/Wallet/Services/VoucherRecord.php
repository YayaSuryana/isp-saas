<?php

namespace App\Modules\Wallet\Services;

/**
 * What RADIUS provisioning needs about one voucher and its hotspot profile.
 */
final readonly class VoucherRecord
{
    public function __construct(
        public int $tenantId,
        public string $username,
        public string $password,
        public VoucherStatus $status,
        public int $hotspotProfileId,
        public string $hotspotProfileName,
        public ?string $rateLimit,
        public int $sharedUsers,
    ) {}
}
