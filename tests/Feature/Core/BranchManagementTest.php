<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Rbac\SystemRole;
use Illuminate\Support\Facades\DB;

/**
 * Branch screens: Superadmin LBUH, Admin Cabang LBU, Eksekutif L, others
 * none (docs/rbac.md). A user tied to a branch only sees that branch (K6).
 */
class BranchManagementTest extends CoreScreenTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return ['name' => 'Cabang Bandung', 'code' => 'bdg-01', 'city' => 'Bandung', 'is_active' => '1', ...$overrides];
    }

    public function test_admin_cabang_creates_and_updates_a_branch(): void
    {
        $admin = $this->userWithRole(SystemRole::AdminCabang);
        $this->signIn($admin);

        $this->post(route('settings.branches.store'), $this->payload())->assertRedirect(route('settings.branches.index'));

        $branch = DB::table('branches')->where('code', 'BDG-01')->first();
        $this->assertSame($this->tenant->id, $branch->tenant_id);
        $this->assertSame($admin->id, $this->lastAudit('created', (new Branch)->getMorphClass())['user_id']);

        $this->put(route('settings.branches.update', $branch->id), $this->payload(['name' => 'Cabang Bandung Timur']))
            ->assertRedirect(route('settings.branches.index'));

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => 'Cabang Bandung Timur']);
        $audit = $this->lastAudit('updated', (new Branch)->getMorphClass());
        $this->assertSame(['name' => 'Cabang Bandung'], $audit['old']);
        $this->assertSame(['name' => 'Cabang Bandung Timur'], $audit['new']);

        $this->get(route('settings.branches.index'))->assertOk()->assertSeeText('Cabang Bandung Timur')->assertSeeText('BDG-01');
    }

    public function test_admin_cabang_cannot_delete_and_sees_no_delete_button(): void
    {
        $branch = $this->branch();
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->get(route('settings.branches.index'))->assertOk()->assertDontSee('action="'.route('settings.branches.destroy', $branch).'"', false);
        $this->delete(route('settings.branches.destroy', $branch))->assertForbidden();
        $this->assertNotSoftDeleted('branches', ['id' => $branch->id]);
    }

    public function test_superadmin_soft_deletes_an_unused_branch(): void
    {
        $branch = $this->branch();
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->delete(route('settings.branches.destroy', $branch))->assertRedirect(route('settings.branches.index'));

        $this->assertSoftDeleted('branches', ['id' => $branch->id]);
        $this->assertNotNull($this->lastAudit('deleted', $branch->getMorphClass()));
    }

    public function test_branch_in_use_is_not_deleted(): void
    {
        $branch = $this->branch(['name' => 'Cabang Sibuk']);
        Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $branch->id]);
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->from(route('settings.branches.index'))->delete(route('settings.branches.destroy', $branch))
            ->assertRedirect(route('settings.branches.index'))
            ->assertSessionHasErrors(['delete' => 'Cabang Sibuk masih punya area atau pengguna. Pindahkan atau hapus dulu.']);

        $this->assertNotSoftDeleted('branches', ['id' => $branch->id]);
    }

    public function test_eksekutif_only_views(): void
    {
        $branch = $this->branch(['name' => 'Cabang Garut']);
        $this->signIn($this->userWithRole(SystemRole::Eksekutif));

        $this->get(route('settings.branches.index'))->assertOk()->assertSeeText('Cabang Garut')
            ->assertDontSee(route('settings.branches.create'))
            ->assertDontSee(route('settings.branches.edit', $branch));
        $this->get(route('settings.branches.create'))->assertForbidden();
        $this->post(route('settings.branches.store'), $this->payload())->assertForbidden();
        $this->get(route('settings.branches.edit', $branch))->assertForbidden();
        $this->put(route('settings.branches.update', $branch), $this->payload())->assertForbidden();
    }

    public function test_roles_without_core_access_are_refused(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->get(route('settings.index'))->assertForbidden();
        $this->get(route('settings.branches.index'))->assertForbidden();
        $this->post(route('settings.branches.store'), $this->payload())->assertForbidden();
    }

    public function test_branch_user_only_sees_and_edits_own_branch(): void
    {
        $own = $this->branch(['name' => 'Cabang Sendiri']);
        $other = $this->branch(['name' => 'Cabang Tetangga']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang, branch: $own));

        $this->get(route('settings.branches.index'))->assertOk()
            ->assertSeeText('Cabang Sendiri')
            ->assertDontSeeText('Cabang Tetangga')
            ->assertDontSee(route('settings.branches.create'));

        $this->get(route('settings.branches.edit', $own))->assertOk();
        $this->get(route('settings.branches.edit', $other))->assertForbidden();
        $this->put(route('settings.branches.update', $other), $this->payload(['code' => $other->code]))->assertForbidden();
        $this->post(route('settings.branches.store'), $this->payload())->assertForbidden();
    }

    public function test_code_is_unique_per_tenant_including_deleted_branches(): void
    {
        $this->branch(['code' => 'BDG-01'])->delete();
        $this->branch(['code' => 'JKT-01'], $this->makeTenant());
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.branches.store'), $this->payload(['code' => 'bdg-01']))
            ->assertSessionHasErrors(['code' => 'Kode cabang sudah dipakai, termasuk oleh cabang yang sudah dihapus.']);

        $this->post(route('settings.branches.store'), $this->payload(['code' => 'JKT-01']))->assertSessionHasNoErrors();
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.branches.store'), ['name' => '', 'code' => 'ada spasi', 'email' => 'bukan-email'])
            ->assertSessionHasErrors([
                'name' => 'Nama cabang wajib diisi.',
                'code' => 'Kode hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
                'email' => 'Format Email tidak valid.',
            ]);
    }

    public function test_only_one_main_branch(): void
    {
        $oldMain = $this->branch(['is_main' => true]);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.branches.store'), $this->payload(['is_main' => '1']))->assertRedirect();

        $this->assertDatabaseHas('branches', ['id' => $oldMain->id, 'is_main' => false]);
        $this->assertSame(1, DB::table('branches')->where('tenant_id', $this->tenant->id)->where('is_main', true)->count());
    }

    public function test_branch_of_another_tenant_is_not_found(): void
    {
        $foreign = $this->branch([], $this->makeTenant());
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->get(route('settings.branches.edit', $foreign))->assertNotFound();
        $this->delete(route('settings.branches.destroy', $foreign))->assertNotFound();
    }
}
