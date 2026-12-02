<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Rbac\SystemRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tenant screens: Superadmin only (docs/rbac.md R6), new tenant gets its
 * roles and first admin (K7), delete is soft.
 */
class TenantManagementTest extends CoreScreenTestCase
{
    /**
     * @return array<string, array<string, mixed>>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'Net Nusantara',
            'domain' => 'netnusantara.id',
            'plan' => 'Pro',
            'max_customers' => 500,
            'max_routers' => 5,
            'is_active' => '1',
            'expired_at' => now()->addYear()->toDateString(),
            'admin_name' => 'Admin Nusantara',
            'admin_email' => 'admin@netnusantara.id',
            'admin_password' => 'rahasia-123',
            'admin_password_confirmation' => 'rahasia-123',
            ...$overrides,
        ];
    }

    public function test_superadmin_sees_every_tenant(): void
    {
        $other = $this->makeTenant(['name' => 'ISP Lain']);
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->get(route('settings.tenants.index'))
            ->assertOk()
            ->assertSeeText($this->tenant->name)
            ->assertSeeText($other->name)
            ->assertSeeText('Tambah tenant');
    }

    /**
     * @return array<string, array{SystemRole}>
     */
    public static function rolesWithoutTenantAccess(): array
    {
        return [
            'Admin Cabang' => [SystemRole::AdminCabang],
            'Eksekutif' => [SystemRole::Eksekutif],
            'NOC' => [SystemRole::Noc],
        ];
    }

    #[DataProvider('rolesWithoutTenantAccess')]
    public function test_other_roles_cannot_open_or_change_tenants(SystemRole $role): void
    {
        $this->signIn($this->userWithRole($role));

        $this->get(route('settings.tenants.index'))->assertForbidden();
        $this->get(route('settings.tenants.create'))->assertForbidden();
        $this->post(route('settings.tenants.store'), $this->validPayload())->assertForbidden();
        $this->put(route('settings.tenants.update', $this->tenant), $this->validPayload())->assertForbidden();
        $this->delete(route('settings.tenants.destroy', $this->tenant))->assertForbidden();

        $this->assertDatabaseMissing('tenants', ['name' => 'Net Nusantara']);
    }

    public function test_tenant_tab_is_only_shown_to_superadmin(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));
        $this->get(route('settings.index'))->assertOk()->assertDontSee(route('settings.tenants.index'));

        $this->signIn($this->userWithRole(SystemRole::Superadmin));
        $this->get(route('settings.index'))->assertOk()->assertSee(route('settings.tenants.index'));
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('settings.tenants.index'))->assertRedirect(route('login'));
    }

    public function test_creating_a_tenant_provisions_roles_and_first_admin(): void
    {
        $superadmin = $this->userWithRole(SystemRole::Superadmin);
        $this->signIn($superadmin);

        $this->post(route('settings.tenants.store'), $this->validPayload())
            ->assertRedirect(route('settings.tenants.index'))
            ->assertSessionHas('status');

        $tenant = DB::table('tenants')->where('name', 'Net Nusantara')->first();
        $this->assertSame('Pro', $tenant->plan);
        $this->assertSame(500, $tenant->max_customers);
        $this->assertSame(5, $tenant->max_routers);

        $this->assertSame(7, DB::table('roles')->where('tenant_id', $tenant->id)->count());

        $admin = DB::table('users')->where('email', 'admin@netnusantara.id')->first();
        $this->assertSame($tenant->id, $admin->tenant_id);
        $this->assertNull($admin->branch_id);
        $this->assertTrue(Hash::check('rahasia-123', $admin->password));

        $assigned = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $admin->id)->get(['roles.name', 'model_has_roles.tenant_id']);
        $this->assertSame([['name' => 'admin_cabang', 'tenant_id' => $tenant->id]], $assigned->map(fn ($row) => (array) $row)->all());

        $audit = $this->lastAudit('created', (new Tenant)->getMorphClass());
        $this->assertSame($tenant->id, $audit['tenant_id']);
        $this->assertSame($superadmin->id, $audit['user_id']);
        $this->assertArrayNotHasKey('password', $this->lastAudit('created', 'App\Modules\Core\Models\User')['new']);
    }

    public function test_new_tenant_admin_can_sign_in(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Superadmin));
        $this->post(route('settings.tenants.store'), $this->validPayload())->assertRedirect();
        $this->post(route('logout'));

        $this->post(route('login.store'), ['email' => 'admin@netnusantara.id', 'password' => 'rahasia-123'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('settings.users.index'))->assertOk()->assertSeeText('Admin Nusantara');
    }

    public function test_store_validates_input(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Superadmin));
        $taken = $this->userWithRole(SystemRole::Noc);

        $this->post(route('settings.tenants.store'), $this->validPayload([
            'name' => '',
            'plan' => '',
            'max_customers' => -1,
            'max_routers' => 'banyak',
            'expired_at' => 'bukan-tanggal',
            'admin_email' => $taken->email,
            'admin_password_confirmation' => 'beda',
        ]))->assertSessionHasErrors([
            'name' => 'Nama ISP wajib diisi.',
            'plan' => 'Plan wajib diisi.',
            'max_customers' => 'Maksimal pelanggan minimal 0.',
            'max_routers',
            'expired_at',
            'admin_email' => 'Email admin sudah dipakai.',
            'admin_password' => 'Konfirmasi Password admin tidak cocok.',
        ]);

        $this->assertSame(1, DB::table('tenants')->count());
    }

    public function test_superadmin_updates_plan_and_limits_with_audit(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Superadmin));
        $target = $this->makeTenant(['plan' => 'basic', 'max_customers' => 100]);

        $this->put(route('settings.tenants.update', $target), $this->validPayload([
            'name' => $target->name,
            'plan' => 'Enterprise',
            'max_customers' => 5000,
            'max_routers' => $target->max_routers,
            'is_active' => '1',
            'expired_at' => '',
        ]))->assertRedirect(route('settings.tenants.index'));

        $this->assertDatabaseHas('tenants', ['id' => $target->id, 'plan' => 'Enterprise', 'max_customers' => 5000, 'expired_at' => null]);
        $this->assertDatabaseMissing('users', ['email' => 'admin@netnusantara.id']);

        $audit = $this->lastAudit('updated', $target->getMorphClass());
        $this->assertSame(['plan' => 'basic', 'max_customers' => 100], array_intersect_key($audit['old'], ['plan' => 1, 'max_customers' => 1]));
        $this->assertSame('Enterprise', $audit['new']['plan']);
    }

    public function test_unchecked_active_box_deactivates_tenant(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Superadmin));
        $target = $this->makeTenant();

        $payload = $this->validPayload(['name' => $target->name]);
        unset($payload['is_active']);

        $this->put(route('settings.tenants.update', $target), $payload)->assertRedirect();

        $this->assertDatabaseHas('tenants', ['id' => $target->id, 'is_active' => false]);
    }

    public function test_delete_is_soft_and_own_tenant_cannot_be_deleted(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Superadmin));
        $target = $this->makeTenant();

        $this->delete(route('settings.tenants.destroy', $target))->assertRedirect(route('settings.tenants.index'));
        $this->assertSoftDeleted('tenants', ['id' => $target->id]);
        $this->assertNotNull($this->lastAudit('deleted', $target->getMorphClass()));

        $this->delete(route('settings.tenants.destroy', $this->tenant))->assertForbidden();
        $this->assertNotSoftDeleted('tenants', ['id' => $this->tenant->id]);
    }
}
