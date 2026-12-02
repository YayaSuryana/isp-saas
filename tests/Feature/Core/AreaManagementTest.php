<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Rbac\SystemRole;
use Illuminate\Support\Facades\DB;

/**
 * Area screens: a tree through parent_id inside one branch.
 */
class AreaManagementTest extends CoreScreenTestCase
{
    private Branch $branchA;

    private Branch $branchB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = $this->branch(['name' => 'Cabang A']);
        $this->branchB = $this->branch(['name' => 'Cabang B']);
    }

    private function area(Branch $branch, array $attributes = []): Area
    {
        return Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $branch->id, ...$attributes]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return ['branch_id' => $this->branchA->id, 'name' => 'Kecamatan Coblong', 'code' => 'cbl', 'is_active' => '1', ...$overrides];
    }

    public function test_creates_a_sub_area_and_lists_it_below_its_parent(): void
    {
        $parent = $this->area($this->branchA, ['name' => 'Kota Bandung']);
        $this->area($this->branchA, ['name' => 'Antapani']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.areas.store'), $this->payload(['parent_id' => $parent->id]))
            ->assertRedirect(route('settings.areas.index'));

        $this->assertDatabaseHas('areas', ['code' => 'CBL', 'parent_id' => $parent->id, 'branch_id' => $this->branchA->id]);
        $this->assertNotNull($this->lastAudit('created', $parent->getMorphClass()));

        $this->get(route('settings.areas.index'))->assertOk()->assertSeeTextInOrder(['Antapani', 'Kota Bandung', 'Kecamatan Coblong']);
    }

    public function test_parent_must_be_in_the_same_branch(): void
    {
        $otherBranchArea = $this->area($this->branchB);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.areas.store'), $this->payload(['parent_id' => $otherBranchArea->id]))
            ->assertSessionHasErrors(['parent_id' => 'Area induk harus berada di cabang yang sama.']);
    }

    public function test_parent_cannot_be_the_area_itself_or_a_descendant(): void
    {
        $root = $this->area($this->branchA, ['code' => 'ROOT']);
        $child = $this->area($this->branchA, ['parent_id' => $root->id]);
        $grandchild = $this->area($this->branchA, ['parent_id' => $child->id]);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        foreach ([$root, $grandchild] as $candidate) {
            $this->put(route('settings.areas.update', $root), $this->payload(['code' => 'ROOT', 'parent_id' => $candidate->id]))
                ->assertSessionHasErrors(['parent_id' => 'Area induk tidak boleh area ini sendiri atau sub-areanya.']);
        }

        $this->assertDatabaseHas('areas', ['id' => $root->id, 'parent_id' => null]);
    }

    public function test_branch_cannot_change_while_area_has_children(): void
    {
        $root = $this->area($this->branchA, ['code' => 'ROOT']);
        $this->area($this->branchA, ['parent_id' => $root->id]);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->put(route('settings.areas.update', $root), $this->payload(['code' => 'ROOT', 'branch_id' => $this->branchB->id]))
            ->assertSessionHasErrors(['branch_id' => 'Cabang tidak bisa diganti selama area ini masih punya sub-area atau pengguna.']);
    }

    public function test_area_with_children_is_not_deleted(): void
    {
        $root = $this->area($this->branchA);
        $leaf = $this->area($this->branchA, ['parent_id' => $root->id]);
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->delete(route('settings.areas.destroy', $root))->assertSessionHasErrors('delete');
        $this->assertNotSoftDeleted('areas', ['id' => $root->id]);

        $this->delete(route('settings.areas.destroy', $leaf))->assertRedirect(route('settings.areas.index'));
        $this->assertSoftDeleted('areas', ['id' => $leaf->id]);
    }

    public function test_code_stays_taken_after_soft_delete(): void
    {
        $this->area($this->branchA, ['code' => 'CBL'])->delete();
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.areas.store'), $this->payload())
            ->assertSessionHasErrors(['code' => 'Kode area sudah dipakai, termasuk oleh area yang sudah dihapus.']);
    }

    public function test_admin_cabang_cannot_delete(): void
    {
        $area = $this->area($this->branchA);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->delete(route('settings.areas.destroy', $area))->assertForbidden();
    }

    public function test_eksekutif_only_views(): void
    {
        $area = $this->area($this->branchA, ['name' => 'Cicaheum']);
        $this->signIn($this->userWithRole(SystemRole::Eksekutif));

        $this->get(route('settings.areas.index'))->assertOk()->assertSeeText('Cicaheum')->assertDontSee(route('settings.areas.edit', $area));
        $this->post(route('settings.areas.store'), $this->payload())->assertForbidden();
        $this->put(route('settings.areas.update', $area), $this->payload())->assertForbidden();
    }

    public function test_branch_user_is_held_to_own_branch(): void
    {
        $ownArea = $this->area($this->branchA, ['name' => 'Area Sendiri']);
        $foreignArea = $this->area($this->branchB, ['name' => 'Area Tetangga']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang, branch: $this->branchA));

        $this->get(route('settings.areas.index'))->assertOk()->assertSeeText('Area Sendiri')->assertDontSeeText('Area Tetangga');
        $this->get(route('settings.areas.edit', $foreignArea))->assertNotFound();

        $this->post(route('settings.areas.store'), $this->payload(['branch_id' => $this->branchB->id, 'code' => 'BARU']))->assertRedirect();
        $this->assertSame($this->branchA->id, DB::table('areas')->where('code', 'BARU')->value('branch_id'));
        $this->assertNotNull($ownArea);
    }
}
