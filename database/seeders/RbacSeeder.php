<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Services\RbacProvisioner;
use Illuminate\Database\Seeder;

/**
 * Permissions, the global Superadmin role, and the seven tenant roles for
 * every tenant (docs/rbac.md). Safe to run again.
 */
class RbacSeeder extends Seeder
{
    public function run(RbacProvisioner $provisioner): void
    {
        $provisioner->provisionPlatform();

        foreach (Tenant::query()->pluck('id') as $tenantId) {
            $provisioner->provisionTenant((int) $tenantId);
        }
    }
}
