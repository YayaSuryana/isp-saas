<?php

namespace App\Shared\Tenancy;

/**
 * Holds the branch of the current user (docs/rbac.md R1). A user without a
 * branch sees the whole tenant; a user with a branch only sees rows of that
 * branch in models using BelongsToBranch.
 *
 * Registered as a scoped singleton, like TenantContext.
 */
class BranchContext
{
    private ?int $branchId = null;

    public function set(?int $branchId): void
    {
        $this->branchId = $branchId;
    }

    public function clear(): void
    {
        $this->branchId = null;
    }

    public function id(): ?int
    {
        return $this->branchId;
    }

    public function has(): bool
    {
        return $this->branchId !== null;
    }
}
