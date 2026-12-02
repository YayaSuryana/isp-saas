<?php

namespace App\Modules\Network\Listeners;

use App\Modules\Network\Services\RadiusProvisioner;
use App\Modules\Wallet\Services\VouchersExpired;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Expired vouchers are removed from RADIUS, so the next login is rejected.
 * A running session ends by the router's own timers.
 */
class RemoveExpiredVouchersFromRadius implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private RadiusProvisioner $provisioner) {}

    public function handle(VouchersExpired $event): void
    {
        $this->provisioner->removeUsers($event->usernames);
    }
}
