<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\SystemAlert;
use App\Modules\Core\Rbac\SystemRole;
use Illuminate\Support\Facades\DB;

/**
 * System Status (decision ISO-F): NOC alerts with retry and dismiss
 * (core.alerts.manage), the auto-isolation summary, the server queue for
 * Superadmin, and the dashboard notice.
 */
class SystemStatusTest extends CoreScreenTestCase
{
    private function alert(array $attributes = []): SystemAlert
    {
        return SystemAlert::factory()->create(['tenant_id' => $this->tenant->id, 'title' => 'Sesi PPPoE budi01 tidak bisa diputus', ...$attributes]);
    }

    public function test_the_noc_sees_open_alerts_of_its_tenant_and_dismisses_one(): void
    {
        $alert = $this->alert(['occurrences' => 3]);
        $this->alert(['title' => 'Sudah ditangani', 'resolved_at' => now()]);
        SystemAlert::factory()->create(['tenant_id' => $this->makeTenant()->id, 'title' => 'Peringatan tenant lain']);
        $noc = $this->userWithRole(SystemRole::Noc);

        $this->signIn($noc)->get(route('system-status.index'))->assertOk()
            ->assertSeeText('Sesi PPPoE budi01 tidak bisa diputus')->assertSeeText('3 kali')->assertSeeText('Putus sesi')
            ->assertSeeText('Diisolir hari ini')->assertSeeText('Tandai selesai')
            ->assertDontSeeText('Sudah ditangani')->assertDontSeeText('Peringatan tenant lain')->assertDontSeeText('Antrean server');

        $this->post(route('system-status.alerts.dismiss', $alert))->assertRedirect()->assertSessionHas('status');

        $this->assertSame(['dismissed', $noc->id], array_values((array) DB::table('system_alerts')->where('id', $alert->id)->select('resolution', 'resolved_by')->first()));
        $this->post(route('system-status.alerts.dismiss', $alert))->assertNotFound();
    }

    public function test_another_tenants_alert_is_not_found(): void
    {
        $foreign = SystemAlert::factory()->create(['tenant_id' => $this->makeTenant()->id]);

        $this->signIn($this->userWithRole(SystemRole::Noc))->post(route('system-status.alerts.dismiss', $foreign))->assertNotFound();
        $this->assertNull(DB::table('system_alerts')->where('id', $foreign->id)->value('resolved_at'));
    }

    public function test_access_per_role(): void
    {
        $alert = $this->alert();

        $this->signIn($this->userWithRole(SystemRole::Keuangan))->get(route('system-status.index'))->assertOk()
            ->assertSeeText('Diisolir hari ini')->assertDontSeeText($alert->title);
        $this->post(route('system-status.alerts.dismiss', $alert))->assertForbidden();
        $this->post(route('system-status.alerts.retry', $alert))->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Reseller))->get(route('system-status.index'))->assertOk()
            ->assertSeeText('Tidak ada status untuk peran Anda')->assertDontSeeText('Diisolir hari ini');

        $this->signIn($this->userWithRole(SystemRole::Superadmin))->get(route('system-status.index'))->assertOk()
            ->assertSeeText($alert->title)->assertSeeText('Antrean server')->assertSeeText('Job gagal (failed_jobs)');
    }

    public function test_retry_without_a_stored_failed_job_says_so(): void
    {
        $alert = $this->alert(['failed_job_uuid' => '6d82bd2f-3450-425b-bbb1-d0c7c951fc76']);

        $this->signIn($this->userWithRole(SystemRole::Noc))->from(route('system-status.index'))
            ->post(route('system-status.alerts.retry', $alert))
            ->assertRedirect(route('system-status.index'))->assertSessionHasErrors('alert');

        $this->assertNull(DB::table('system_alerts')->where('id', $alert->id)->value('resolved_at'));
    }

    public function test_the_dashboard_tells_the_noc_about_open_alerts(): void
    {
        $this->alert();
        $this->alert(['title' => 'RADIUS untuk sari02 tidak bisa diperbarui']);

        $this->signIn($this->userWithRole(SystemRole::Noc))->get(route('dashboard'))->assertOk()
            ->assertSeeText('2 peringatan sistem belum ditindaklanjuti.');
        $this->signIn($this->userWithRole(SystemRole::Keuangan))->get(route('dashboard'))->assertOk()
            ->assertDontSeeText('peringatan sistem');
    }
}
