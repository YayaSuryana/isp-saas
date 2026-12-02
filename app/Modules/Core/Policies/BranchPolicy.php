<?php

namespace App\Modules\Core\Policies;

use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\User;
use App\Shared\Tenancy\BranchContext;

/**
 * A user tied to a branch only sees and edits that branch and cannot create
 * or delete branches (docs/rbac.md R1, decision K6 in S2.5).
 */
class BranchPolicy
{
    public function __construct(private BranchContext $branchContext) {}

    public function view(User $user, Branch $branch): bool
    {
        return $user->can('core.view') && $this->withinScope($branch);
    }

    public function create(User $user): bool
    {
        return $user->can('core.create') && ! $this->branchContext->has();
    }

    public function update(User $user, Branch $branch): bool
    {
        return $user->can('core.update') && $this->withinScope($branch);
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $user->can('core.delete') && ! $this->branchContext->has();
    }

    private function withinScope(Branch $branch): bool
    {
        return ! $this->branchContext->has() || $this->branchContext->id() === $branch->getKey();
    }
}
