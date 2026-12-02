<?php

namespace App\Modules\Wallet\Policies;

use App\Modules\Core\Services\UserDirectory;
use App\Modules\Wallet\Models\VoucherBatch;
use Illuminate\Foundation\Auth\User;

/**
 * A batch is visible like the wallet it was paid from: a Reseller only sees
 * its own batches (docs/rbac.md footnote ³).
 */
class VoucherBatchPolicy
{
    public function __construct(private UserDirectory $users) {}

    public function view(User $user, VoucherBatch $batch): bool
    {
        return $user->can('wallet.view')
            && (! $this->users->isReseller($user) || $batch->user_id === $user->getAuthIdentifier());
    }
}
