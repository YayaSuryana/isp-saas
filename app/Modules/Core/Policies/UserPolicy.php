<?php

namespace App\Modules\Core\Policies;

use App\Modules\Core\Models\User;

/**
 * Only a Superadmin may change a Superadmin account (docs/rbac.md,
 * footnote ²). Users are deactivated, not deleted (decision K4, S2.5).
 */
class UserPolicy
{
    public function update(User $actor, User $target): bool
    {
        return $actor->can('core.update') && ($actor->isSuperadmin() || ! $target->isSuperadmin());
    }

    /**
     * Nobody deactivates their own account, so a tenant cannot lock out its
     * last admin by accident.
     */
    public function changeStatus(User $actor, User $target): bool
    {
        return $this->update($actor, $target) && $actor->isNot($target);
    }
}
