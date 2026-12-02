<?php

namespace App\Modules\Core\Rbac;

use App\Modules\Core\Models\Role;
use App\Modules\Core\Models\User;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Collection;

/**
 * Which roles a user may give to others (docs/rbac.md, footnote ²).
 *
 * Superadmin may give every role of the active tenant and the global
 * Superadmin role. Anyone else may only give a role whose permissions they
 * hold themselves, and never Superadmin.
 */
class RoleAssignment
{
    public function __construct(private TenantContext $tenantContext) {}

    /**
     * Roles of the active tenant plus the global Superadmin role.
     *
     * @return Collection<int, Role>
     */
    public function availableRoles(): Collection
    {
        return Role::query()
            ->with('permissions')
            ->where(fn ($query) => $query
                ->where('tenant_id', $this->tenantContext->id())
                ->orWhere(fn ($global) => $global->whereNull('tenant_id')->where('name', SystemRole::Superadmin->value)))
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, Role>
     */
    public function assignableBy(User $actor): Collection
    {
        $roles = $this->availableRoles();

        if ($actor->isSuperadmin()) {
            return $roles;
        }

        $held = $actor->getAllPermissions()->pluck('name');

        return $roles
            ->reject(fn (Role $role): bool => $role->name === SystemRole::Superadmin->value)
            ->filter(fn (Role $role): bool => $role->permissions->pluck('name')->diff($held)->isEmpty())
            ->values();
    }

    /**
     * The roles the target ends up with: what the actor selected among the
     * roles they may give, plus the target's roles the actor may not touch.
     *
     * @param  list<int>  $selectedRoleIds
     * @return Collection<int, Role>
     */
    public function resolve(User $actor, User $target, array $selectedRoleIds): Collection
    {
        $assignable = $this->assignableBy($actor);
        $assignableIds = $assignable->modelKeys();

        $kept = $target->roles->reject(fn (Role $role): bool => in_array($role->getKey(), $assignableIds, true));
        $selected = $assignable->filter(fn (Role $role): bool => in_array($role->getKey(), $selectedRoleIds, true));

        return $kept->concat($selected)->values();
    }

    public static function label(Role $role): string
    {
        return SystemRole::tryFrom($role->name)?->label() ?? $role->name;
    }
}
