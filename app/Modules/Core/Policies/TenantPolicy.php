<?php

namespace App\Modules\Core\Policies;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;

/**
 * Tenants are managed by Superadmin only (docs/rbac.md R6). The core.*
 * permission is still required, so revoking it also closes this screen.
 */
class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('core.view') && $user->isSuperadmin();
    }

    public function create(User $user): bool
    {
        return $user->can('core.create') && $user->isSuperadmin();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->can('core.update') && $user->isSuperadmin();
    }

    /**
     * A Superadmin cannot delete their own home tenant.
     */
    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->can('core.delete') && $user->isSuperadmin() && $tenant->getKey() !== $user->tenant_id;
    }
}
