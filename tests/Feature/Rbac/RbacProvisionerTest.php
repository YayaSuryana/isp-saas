<?php

namespace Tests\Feature\Rbac;

use App\Modules\Core\Models\Role;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\RoleMatrix;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\RbacProvisioner;
use App\Shared\Tenancy\TenantContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Tests\TestCase;

class RbacProvisionerTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_permissions_global_superadmin_and_seven_roles_per_tenant(): void
    {
        $tenants = Tenant::factory()->count(2)->create();

        $this->seed(RbacSeeder::class);

        $this->assertDatabaseCount('permissions', count(RoleMatrix::permissions()));
        $this->assertSame(['superadmin'], Role::query()->whereNull('tenant_id')->pluck('name')->all());

        foreach ($tenants as $tenant) {
            $this->assertEqualsCanonicalizing(
                ['admin_cabang', 'noc', 'keuangan', 'teknisi', 'helpdesk', 'reseller', 'eksekutif'],
                Role::query()->where('tenant_id', $tenant->id)->pluck('name')->all(),
            );
        }
    }

    public function test_seeder_can_run_again_without_duplicates_and_keeps_configured_permissions(): void
    {
        $tenant = Tenant::factory()->create();
        $this->seed(RbacSeeder::class);

        $noc = Role::query()->where('tenant_id', $tenant->id)->where('name', 'noc')->sole();
        $noc->revokePermissionTo('billing.isolate');

        $this->seed(RbacSeeder::class);

        $this->assertDatabaseCount('permissions', count(RoleMatrix::permissions()));
        $this->assertDatabaseCount('roles', 1 + 7);
        $this->assertFalse($noc->fresh()->hasPermissionTo('billing.isolate'), 'Seeder mengembalikan izin yang sudah dicabut tenant.');
    }

    public function test_changing_a_role_of_tenant_b_does_not_affect_tenant_a(): void
    {
        $userA = User::factory()->create(['branch_id' => null, 'area_id' => null]);
        $tenantB = Tenant::factory()->create();

        $provisioner = app(RbacProvisioner::class);
        $provisioner->provisionPlatform();
        $provisioner->provisionTenant($userA->tenant_id);
        $provisioner->provisionTenant($tenantB->id);

        $context = app(TenantContext::class);
        $context->run($userA->tenant_id, fn () => $userA->assignRole(SystemRole::Noc->value));

        Role::query()->where('tenant_id', $tenantB->id)->where('name', 'noc')->sole()->syncPermissions([]);

        $context->run($userA->tenant_id, function () use ($userA): void {
            $this->assertTrue($userA->fresh()->hasPermissionTo('billing.isolate'));
            $this->assertSame(
                [$userA->tenant_id],
                $userA->fresh()->roles->pluck('tenant_id')->unique()->values()->all(),
            );
        });
    }

    public function test_roles_of_another_tenant_are_not_visible_to_a_user(): void
    {
        $userA = User::factory()->create(['branch_id' => null, 'area_id' => null]);
        $tenantB = Tenant::factory()->create();

        $provisioner = app(RbacProvisioner::class);
        $provisioner->provisionPlatform();
        $provisioner->provisionTenant($tenantB->id);

        $this->expectException(RoleDoesNotExist::class);

        app(TenantContext::class)->run($userA->tenant_id, fn () => $userA->assignRole(SystemRole::Noc->value));
    }
}
