<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Rbac\SystemRole;
use Illuminate\Support\Facades\DB;

/**
 * Parameter screens: key-value settings per tenant, value checked against
 * its type (K5). Delete is permanent and only for core.delete.
 */
class SettingManagementTest extends CoreScreenTestCase
{
    public function test_admin_cabang_creates_and_updates_a_setting(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.values.store'), ['group' => 'Billing', 'key' => 'due_day', 'type' => 'integer', 'value' => '10'])
            ->assertRedirect(route('settings.values.index'));

        $row = DB::table('settings')->where('key', 'due_day')->first();
        $this->assertSame($this->tenant->id, $row->tenant_id);
        $this->assertSame('billing', $row->group);
        $this->assertFalse($row->is_public);

        $this->put(route('settings.values.update', $row->id), ['group' => 'billing', 'key' => 'due_day', 'type' => 'integer', 'value' => '15', 'is_public' => '1'])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', ['id' => $row->id, 'value' => '15', 'is_public' => true]);
        $this->assertSame(['value' => '10', 'is_public' => false], $this->lastAudit('updated', (new Setting)->getMorphClass())['old']);

        $this->get(route('settings.values.index'))->assertOk()->assertSeeText('due_day')->assertSeeText('Bilangan bulat');
    }

    public function test_value_is_checked_against_its_type(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.values.store'), ['group' => 'billing', 'key' => 'a', 'type' => 'integer', 'value' => 'sepuluh'])
            ->assertSessionHasErrors(['value' => 'Nilai harus berupa bilangan bulat.']);
        $this->post(route('settings.values.store'), ['group' => 'billing', 'key' => 'b', 'type' => 'boolean', 'value' => 'ya'])
            ->assertSessionHasErrors(['value' => 'Nilai harus Ya atau Tidak.']);
        $this->post(route('settings.values.store'), ['group' => 'billing', 'key' => 'c', 'type' => 'json', 'value' => '{rusak'])
            ->assertSessionHasErrors(['value' => 'Nilai harus berupa JSON yang valid.']);
        $this->post(route('settings.values.store'), ['group' => 'billing', 'key' => 'd', 'type' => 'tanggal', 'value' => 'x'])
            ->assertSessionHasErrors(['type' => 'Tipe yang dipilih tidak valid.']);

        $this->assertSame(0, DB::table('settings')->count());
    }

    public function test_key_is_unique_per_group_and_tenant(): void
    {
        Setting::factory()->create(['tenant_id' => $this->tenant->id, 'group' => 'billing', 'key' => 'due_day']);
        Setting::factory()->create(['tenant_id' => $this->makeTenant()->id, 'group' => 'billing', 'key' => 'grace_days']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('settings.values.store'), ['group' => 'billing', 'key' => 'due_day', 'type' => 'string', 'value' => 'x'])
            ->assertSessionHasErrors(['key' => 'Kunci ini sudah ada di grup yang sama.']);
        $this->post(route('settings.values.store'), ['group' => 'notifikasi', 'key' => 'due_day', 'type' => 'string', 'value' => 'x'])
            ->assertSessionHasNoErrors();
        $this->post(route('settings.values.store'), ['group' => 'billing', 'key' => 'grace_days', 'type' => 'string', 'value' => 'x'])
            ->assertSessionHasNoErrors();
    }

    public function test_only_superadmin_deletes_and_delete_is_permanent(): void
    {
        $setting = Setting::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->signIn($this->userWithRole(SystemRole::AdminCabang));
        $this->delete(route('settings.values.destroy', $setting))->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Superadmin));
        $this->delete(route('settings.values.destroy', $setting))->assertRedirect(route('settings.values.index'));

        $this->assertDatabaseMissing('settings', ['id' => $setting->id]);
        $this->assertNotNull($this->lastAudit('deleted', $setting->getMorphClass()));
    }

    public function test_eksekutif_only_views_and_noc_is_refused(): void
    {
        $setting = Setting::factory()->create(['tenant_id' => $this->tenant->id, 'key' => 'grace_days']);

        $this->signIn($this->userWithRole(SystemRole::Eksekutif));
        $this->get(route('settings.values.index'))->assertOk()->assertSeeText('grace_days');
        $this->get(route('settings.values.create'))->assertForbidden();
        $this->put(route('settings.values.update', $setting), [])->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Noc));
        $this->get(route('settings.values.index'))->assertForbidden();
    }

    public function test_setting_of_another_tenant_is_not_found(): void
    {
        $foreign = Setting::factory()->create(['tenant_id' => $this->makeTenant()->id]);
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->get(route('settings.values.edit', $foreign))->assertNotFound();
        $this->delete(route('settings.values.destroy', $foreign))->assertNotFound();
        $this->assertDatabaseHas('settings', ['id' => $foreign->id]);
    }
}
