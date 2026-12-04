<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Role;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * User screens. Admin Cabang may only give roles whose permissions they
 * hold and may not touch Superadmin accounts (docs/rbac.md footnote ²).
 * Users are deactivated, not deleted (K4).
 */
class UserManagementTest extends CoreScreenTestCase
{
    private function roleId(SystemRole $role, bool $global = false): int
    {
        return Role::query()
            ->where('name', $role->value)
            ->where('tenant_id', $global ? null : $this->tenant->id)
            ->value('id');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Rina NOC',
            'email' => 'rina@isp.test',
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
            'roles' => [$this->roleId(SystemRole::Noc)],
            ...$overrides,
        ];
    }

    public function test_admin_cabang_creates_a_user_with_a_role(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.users.store'), $this->payload())->assertRedirect(route('settings.users.index'));

        $user = DB::table('users')->where('email', 'rina@isp.test')->first();
        $this->assertSame($this->tenant->id, $user->tenant_id);
        $this->assertTrue(Hash::check('rahasia-123', $user->password));
        $this->assertSame(['noc'], $this->roleNamesOf($user->id));

        $audit = $this->lastAudit('created', (new User)->getMorphClass());
        $this->assertSame(['noc'], $audit['new']['roles']);
        $this->assertArrayNotHasKey('password', $audit['new']);
        $this->assertArrayNotHasKey('remember_token', $audit['new']);
    }

    public function test_admin_cabang_cannot_give_superadmin_or_roles_with_permissions_they_lack(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->get(route('settings.users.create'))->assertOk()
            ->assertDontSee('value="'.$this->roleId(SystemRole::Superadmin, global: true).'"', false)
            ->assertDontSeeText('Keuangan');

        $this->post(route('settings.users.store'), $this->payload(['roles' => [$this->roleId(SystemRole::Superadmin, global: true)]]))
            ->assertSessionHasErrors(['roles.0' => 'Anda tidak boleh memberi peran itu.']);

        // Keuangan holds billing.period.close, which Admin Cabang does not have.
        $this->post(route('settings.users.store'), $this->payload(['roles' => [$this->roleId(SystemRole::Keuangan)]]))
            ->assertSessionHasErrors('roles.0');

        $this->assertDatabaseMissing('users', ['email' => 'rina@isp.test']);
    }

    public function test_superadmin_may_give_every_role(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->post(route('settings.users.store'), $this->payload([
            'roles' => [$this->roleId(SystemRole::Keuangan), $this->roleId(SystemRole::Superadmin, global: true)],
        ]))->assertRedirect();

        $userId = DB::table('users')->where('email', 'rina@isp.test')->value('id');
        $this->assertSame(['keuangan', 'superadmin'], $this->roleNamesOf($userId));
    }

    public function test_update_keeps_roles_the_admin_may_not_touch(): void
    {
        $target = $this->userWithRole(SystemRole::Keuangan);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->get(route('settings.users.edit', $target))->assertOk()->assertSeeText('Peran yang terkunci');

        $this->put(route('settings.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'roles' => [$this->roleId(SystemRole::Helpdesk)],
        ])->assertRedirect(route('settings.users.index'));

        $this->assertSame(['helpdesk', 'keuangan'], $this->roleNamesOf($target));
        $audit = $this->lastAudit('updated', $target->getMorphClass());
        $this->assertSame(['roles' => ['keuangan']], $audit['old']);
        $this->assertSame(['roles' => ['helpdesk', 'keuangan']], $audit['new']);
    }

    public function test_password_stays_when_left_empty(): void
    {
        $target = $this->userWithRole(SystemRole::Noc);
        $hash = $target->password;
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->put(route('settings.users.update', $target), [
            'name' => 'Nama Baru', 'email' => $target->email, 'password' => '', 'password_confirmation' => '',
            'roles' => [$this->roleId(SystemRole::Noc)],
        ])->assertSessionHasNoErrors();

        $this->assertSame($hash, DB::table('users')->where('id', $target->id)->value('password'));
        $this->assertSame('Nama Baru', DB::table('users')->where('id', $target->id)->value('name'));
    }

    public function test_admin_cabang_cannot_change_a_superadmin_account(): void
    {
        $superadmin = $this->userWithRole(SystemRole::Superadmin);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->get(route('settings.users.index'))->assertOk()->assertDontSee(route('settings.users.edit', $superadmin));
        $this->get(route('settings.users.edit', $superadmin))->assertForbidden();
        $this->put(route('settings.users.update', $superadmin), ['name' => 'X', 'email' => $superadmin->email])->assertForbidden();
        $this->patch(route('settings.users.deactivate', $superadmin))->assertForbidden();
    }

    public function test_deactivate_and_activate_instead_of_delete(): void
    {
        $target = $this->userWithRole(SystemRole::Teknisi);
        $admin = $this->userWithRole(SystemRole::AdminCabang);
        $this->signIn($admin);

        $this->from(route('settings.users.index'))->patch(route('settings.users.deactivate', $target))
            ->assertRedirect(route('settings.users.index'));
        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_active' => false]);
        $this->assertSame(['is_active' => false], $this->lastAudit('updated', $target->getMorphClass())['new']);

        $this->patch(route('settings.users.activate', $target))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_active' => true]);

        $this->patch(route('settings.users.deactivate', $admin))->assertForbidden();
        $this->delete('/settings/users/'.$target->id)->assertStatus(405);
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $target = $this->userWithRole(SystemRole::Teknisi);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));
        $this->patch(route('settings.users.deactivate', $target));
        $this->post(route('logout'));

        $this->post(route('login.store'), ['email' => $target->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Email, ID pelanggan, atau password salah.']);
    }

    public function test_area_must_belong_to_the_chosen_branch(): void
    {
        $branchA = $this->branch();
        $branchB = $this->branch();
        $areaB = Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $branchB->id]);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.users.store'), $this->payload(['branch_id' => $branchA->id, 'area_id' => $areaB->id]))
            ->assertSessionHasErrors(['area_id' => 'Area harus berada di cabang yang dipilih.']);
    }

    public function test_branch_user_creates_users_in_own_branch_only(): void
    {
        $own = $this->branch();
        $other = $this->branch();
        $outsider = $this->userWithRole(SystemRole::Noc, branch: $other, attributes: ['name' => 'Orang Cabang Lain']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang, branch: $own));

        $this->post(route('settings.users.store'), $this->payload(['branch_id' => $other->id]))->assertRedirect();
        $this->assertSame($own->id, DB::table('users')->where('email', 'rina@isp.test')->value('branch_id'));

        $this->get(route('settings.users.index'))->assertOk()->assertDontSeeText('Orang Cabang Lain');
        $this->get(route('settings.users.edit', $outsider))->assertNotFound();
    }

    public function test_validation(): void
    {
        $existing = $this->userWithRole(SystemRole::Noc);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.users.store'), [
            'name' => '', 'email' => $existing->email, 'password' => 'pendek', 'password_confirmation' => 'pendek', 'roles' => [],
        ])->assertSessionHasErrors([
            'name' => 'Nama wajib diisi.',
            'email' => 'Email sudah dipakai.',
            'password' => 'Password minimal 8 karakter.',
            'roles' => 'Pilih minimal satu peran.',
        ]);
    }

    public function test_eksekutif_only_views(): void
    {
        $target = $this->userWithRole(SystemRole::Noc, attributes: ['name' => 'Budi Lapangan']);
        $this->signIn($this->userWithRole(SystemRole::Eksekutif));

        $this->get(route('settings.users.index'))->assertOk()->assertSeeText('Budi Lapangan')->assertDontSee(route('settings.users.edit', $target));
        $this->get(route('settings.users.create'))->assertForbidden();
        $this->post(route('settings.users.store'), $this->payload())->assertForbidden();
        $this->put(route('settings.users.update', $target), $this->payload())->assertForbidden();
        $this->patch(route('settings.users.deactivate', $target))->assertForbidden();
    }

    public function test_user_of_another_tenant_is_not_found(): void
    {
        $foreign = $this->userWithRole(SystemRole::Noc, $this->makeTenant());
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->get(route('settings.users.edit', $foreign))->assertNotFound();
        $this->get(route('settings.users.index'))->assertDontSeeText($foreign->email);
    }
}
