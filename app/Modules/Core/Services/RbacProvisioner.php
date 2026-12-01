<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Permission;
use App\Modules\Core\Models\Role;
use App\Modules\Core\Rbac\RoleMatrix;
use App\Modules\Core\Rbac\SystemRole;
use App\Shared\Tenancy\TenantContext;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the permissions and the eight roles of docs/rbac.md.
 *
 * Safe to run again: missing permissions and roles are added, existing
 * roles keep the permissions a tenant configured for them.
 */
class RbacProvisioner
{
    public const GUARD = 'web';

    public function __construct(
        private TenantContext $tenantContext,
        private PermissionRegistrar $registrar,
    ) {}

    /**
     * Permissions and the global Superadmin role.
     */
    public function provisionPlatform(): void
    {
        foreach (RoleMatrix::permissions() as $name) {
            Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => self::GUARD]);
        }

        $this->registrar->forgetCachedPermissions();

        $this->createRole(SystemRole::Superadmin, null);
    }

    /**
     * The seven tenant roles for one tenant. Call after provisionPlatform().
     */
    public function provisionTenant(int $tenantId): void
    {
        $this->tenantContext->run($tenantId, function () use ($tenantId): void {
            foreach (SystemRole::cases() as $role) {
                if (! $role->isGlobal()) {
                    $this->createRole($role, $tenantId);
                }
            }
        });
    }

    private function createRole(SystemRole $role, ?int $tenantId): void
    {
        $exists = Role::query()
            ->where('name', $role->value)
            ->where('guard_name', self::GUARD)
            ->where('tenant_id', $tenantId)
            ->exists();

        if ($exists) {
            return;
        }

        $model = Role::query()->create(['name' => $role->value, 'guard_name' => self::GUARD, 'tenant_id' => $tenantId]);
        $model->syncPermissions(RoleMatrix::permissionsFor($role));

        $this->registrar->forgetCachedPermissions();
    }
}
