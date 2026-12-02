<?php

namespace App\Modules\Wallet\Services;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Vouchers reached the end of their validity (vouchers:expire). Network
 * removes them from RADIUS so the next login is rejected.
 */
final class VouchersExpired
{
    use Dispatchable;

    /**
     * @param  list<string>  $usernames
     */
    public function __construct(public readonly array $usernames) {}
}
