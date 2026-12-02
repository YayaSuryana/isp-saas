<?php

namespace App\Modules\Wallet\Policies;

use App\Modules\Core\Services\UserDirectory;
use App\Modules\Wallet\Models\ResellerWallet;
use Illuminate\Foundation\Auth\User;

/**
 * docs/rbac.md: everyone with wallet.view sees the wallets of the tenant,
 * except a Reseller, who only sees its own (footnote ³). Top-up needs
 * wallet.topup; voucher batches need wallet.voucher.generate.
 */
class ResellerWalletPolicy
{
    public function __construct(private UserDirectory $users) {}

    public function view(User $user, ResellerWallet $wallet): bool
    {
        return $user->can('wallet.view') && $this->withinReach($user, $wallet);
    }

    public function topup(User $user, ResellerWallet $wallet): bool
    {
        return $user->can('wallet.topup') && $this->withinReach($user, $wallet);
    }

    public function generateVouchers(User $user, ResellerWallet $wallet): bool
    {
        return $user->can('wallet.voucher.generate') && $this->withinReach($user, $wallet);
    }

    private function withinReach(User $user, ResellerWallet $wallet): bool
    {
        return ! $this->users->isReseller($user) || $wallet->user_id === $user->getAuthIdentifier();
    }
}
