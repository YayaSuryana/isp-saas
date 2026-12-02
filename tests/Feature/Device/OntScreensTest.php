<?php

namespace Tests\Feature\Device;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Device\Integrations\AcsDevice as AcsDeviceRecord;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\FakeAcsDriver;
use App\Modules\Device\Models\AcsDevice;
use App\Modules\Device\Services\OntActions;
use App\Shared\Integrations\ConnectionFailedException;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Customer\CustomerScreenTestCase;

/**
 * Devices menu (UI Perangkat ONT) per role (docs/rbac.md: Device, Reboot
 * ONT, device.ont.configure), with the fake AcsDriver.
 */
class OntScreensTest extends CustomerScreenTestCase
{
    private AcsDevice $online;

    private AcsDevice $offline;

    protected function setUp(): void
    {
        parent::setUp();

        $this->online = $this->ont('ZTE-F670L-1', 'ZTEG00000001', 'Budi Santoso', 'budi01', now()->subMinutes(2), 'ZTE', 'F670L', 'aa:bb:cc:dd:ee:01');
        $this->offline = $this->ont('HW-HG8245H5-2', '48575443A2', 'Siti Aminah', 'siti02', now()->subHours(2), 'Huawei', 'HG8245H5', 'aa:bb:cc:dd:ee:02');

        $this->fake()
            ->addDevice(new AcsDeviceRecord('ZTE-F670L-1', 'ZTEG00000001', 'ZTE', 'F670L'), online: true, ssid: 'Rumah-Budi')
            ->addDevice(new AcsDeviceRecord('HW-HG8245H5-2', '48575443A2', 'Huawei', 'HG8245H5', lastInformAt: now()->subHours(2)->toDateTimeImmutable()), online: false);
    }

    private function fake(): FakeAcsDriver
    {
        return app(AcsDriver::class);
    }

    private function ont(string $genieacsId, string $serial, string $name, string $username, $lastInform, string $vendor, string $product, string $mac, ?int $branchId = null, ?int $areaId = null): AcsDevice
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $branchId ?? $this->branchA->id, 'area_id' => $areaId ?? $this->areaA->id, 'name' => $name]);
        $service = InternetService::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'router_id' => $this->router->id,
            'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'username' => $username,
        ]);

        return AcsDevice::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'internet_service_id' => $service->id,
            'genieacs_id' => $genieacsId, 'serial_number' => $serial, 'vendor' => $vendor, 'product_class' => $product,
            'mac_address' => $mac, 'last_inform_at' => $lastInform,
        ]);
    }

    private function auditCount(): int
    {
        return DB::table('audit_logs')->whereIn('action', [OntActions::WIFI_CHANGED, OntActions::REBOOTED])->count();
    }

    public function test_list_with_state_counts_search_and_filter(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->get(route('devices.index'))->assertOk()
            ->assertSeeText('ZTE F670L')->assertSeeText('Budi Santoso')->assertSeeText('budi01')->assertSeeText('AA:BB:CC:DD:EE:01')
            ->assertSeeText('Huawei HG8245H5')
            ->assertSeeText('2 perangkat')
            ->assertDontSeeText('Sinkron dari GenieACS');

        $this->get(route('devices.index', ['status' => 'offline']))->assertSeeText('Siti Aminah')->assertDontSeeText('Budi Santoso');
        $this->get(route('devices.index', ['status' => 'online']))->assertSeeText('Budi Santoso')->assertDontSeeText('Siti Aminah');
        $this->get(route('devices.index', ['q' => 'siti']))->assertSeeText('48575443A2')->assertDontSeeText('ZTEG00000001');
        $this->get(route('devices.index', ['q' => 'AA-BB-CC-DD-EE-01']))->assertSeeText('ZTEG00000001')->assertDontSeeText('48575443A2');
        $this->get(route('devices.index', ['q' => 'ZTEG0000']))->assertSeeText('Budi Santoso')->assertDontSeeText('Siti Aminah');

        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('devices.index'))->assertForbidden();
    }

    public function test_detail_reads_live_status_and_shows_actions_by_permission(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->get(route('devices.show', $this->online))->assertOk()
            ->assertSeeText('Manajemen perangkat')->assertSeeText('Online')->assertSeeText('Rumah-Budi')
            ->assertSeeText('ZTEG00000001')->assertSeeText('0 hari, 01:00:00')
            ->assertSee('id="reboot-modal"', false)->assertSee('id="wifi-modal"', false);

        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->get(route('devices.show', $this->online))->assertOk()
            ->assertDontSee('id="reboot-modal"', false)->assertDontSee('id="wifi-modal"', false)->assertDontSeeText('Aksi jaringan');
    }

    public function test_detail_falls_back_to_stored_data_when_genieacs_fails(): void
    {
        $this->fake()->failAlways(new ConnectionFailedException('GenieACS tidak bisa dihubungi saat membaca perangkat.'));
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->get(route('devices.show', $this->online))->assertOk()
            ->assertSeeText('Status langsung tidak bisa dibaca (GenieACS tidak bisa dihubungi saat membaca perangkat.)')
            ->assertSeeText('Online')->assertSeeText('SSID belum terbaca');
    }

    public function test_wifi_change_is_applied_and_audited_without_the_password(): void
    {
        $user = $this->userWithRole(SystemRole::Teknisi);
        $this->signIn($user);

        $response = $this->from(route('devices.show', $this->online))
            ->post(route('devices.wifi', $this->online), ['ssid' => 'Budi-Baru', 'password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1'])
            ->assertRedirect(route('devices.show', $this->online))
            ->assertSessionHas('status', 'SSID Budi-Baru dan password Wi-Fi baru diterapkan di ZTEG00000001.');

        $this->assertSame('Budi-Baru', $this->fake()->deviceStatus('ZTE-F670L-1')->ssid);
        $log = DB::table('audit_logs')->where('action', OntActions::WIFI_CHANGED)->sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertStringNotContainsString('rahasia-baru-1', $log->new_values);
        $this->assertStringNotContainsString('rahasia-baru-1', serialize(session()->all()));
        $this->get(route('devices.show', $this->online))->assertDontSee('rahasia-baru-1');
        $this->assertStringNotContainsString('rahasia-baru-1', (string) $response->getContent());
    }

    public function test_wifi_validation(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->post(route('devices.wifi', $this->online), ['ssid' => str_repeat('a', 33), 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors(['ssid' => 'SSID paling banyak 32 karakter.', 'password' => 'Password Wi-Fi minimal 8 karakter.']);
        $this->post(route('devices.wifi', $this->online), ['ssid' => '', 'password' => 'rahasia-123', 'password_confirmation' => 'beda-12345'])
            ->assertSessionHasErrors(['ssid' => 'SSID wajib diisi.', 'password' => 'Konfirmasi password tidak sama.']);
        $this->post(route('devices.wifi', $this->online), ['ssid' => 'A', 'password' => str_repeat('x', 64), 'password_confirmation' => str_repeat('x', 64)])
            ->assertSessionHasErrors(['password' => 'Password Wi-Fi paling banyak 63 karakter.']);

        $this->assertSame(0, $this->auditCount());
        $this->fake()->assertNotCalled('setWifi');
    }

    public function test_reboot_of_an_offline_ont_is_queued_and_audited(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->post(route('devices.reboot', $this->offline))
            ->assertSessionHas('status', 'Reboot diantre: perangkat tidak menjawab sekarang. GenieACS menerapkannya saat perangkat terhubung lagi.');
        $this->assertSame('queued', json_decode(DB::table('audit_logs')->where('action', OntActions::REBOOTED)->sole()->new_values, true)['task_status']);
        $this->assertCount(1, $this->fake()->queuedTasks('HW-HG8245H5-2'));

        $this->post(route('devices.reboot', $this->online))->assertSessionHas('status', 'ZTEG00000001 sedang di-reboot; koneksi pelanggan putus 1–3 menit.');
    }

    public function test_permissions_for_actions(): void
    {
        foreach ([SystemRole::Keuangan, SystemRole::Eksekutif] as $role) {
            $this->signIn($this->userWithRole($role));
            $this->post(route('devices.reboot', $this->online))->assertForbidden();
            $this->post(route('devices.wifi', $this->online), ['ssid' => 'X', 'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123'])->assertForbidden();
            $this->post(route('devices.sync'))->assertForbidden();
        }

        $this->assertSame(0, $this->auditCount());
    }

    public function test_driver_failure_is_shown_and_not_audited(): void
    {
        $this->fake()->failNext('reboot', new ConnectionFailedException('GenieACS tidak bisa dihubungi saat me-reboot perangkat.'));
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->from(route('devices.show', $this->online))->post(route('devices.reboot', $this->online))
            ->assertSessionHasErrors(['ont' => 'Reboot tidak dikirim: GenieACS tidak bisa dihubungi saat me-reboot perangkat.']);
        $this->assertSame(0, $this->auditCount());
    }

    public function test_branch_and_tenant_scope(): void
    {
        $otherBranch = $this->branch();
        $otherArea = Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $otherBranch->id]);
        $foreignBranch = $this->ont('FH-AN5506-3', 'FHTT00000003', 'Pelanggan Cimahi', 'cmh03', now(), 'Fiberhome', 'AN5506', 'aa:bb:cc:dd:ee:03', $otherBranch->id, $otherArea->id);
        $foreignTenant = AcsDevice::factory()->create(['genieacs_id' => 'OTHER-TENANT-1']);

        $this->signIn($this->userWithRole(SystemRole::Teknisi, branch: $this->branchA));
        $this->get(route('devices.index'))->assertOk()->assertSeeText('Budi Santoso')->assertDontSeeText('Pelanggan Cimahi')->assertSeeText('2 perangkat');
        $this->get(route('devices.show', $foreignBranch))->assertNotFound();
        $this->post(route('devices.reboot', $foreignBranch))->assertNotFound();
        $this->get(route('devices.show', $foreignTenant))->assertNotFound();
        $this->get('/devices/bukan-angka')->assertNotFound();
        $this->fake()->assertNotCalled('reboot');
    }

    public function test_sync_button_queues_the_genieacs_sync(): void
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id]);
        InternetService::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'router_id' => $this->router->id,
            'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'username' => 'baru04',
        ]);
        $this->fake()->addDevice(new AcsDeviceRecord('ZTE-NEW-4', 'ZTEG00000004', 'ZTE', 'F670L', pppoeUsername: 'baru04'));
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->post(route('devices.sync'))->assertSessionHas('status', 'Sinkron dari GenieACS dijadwalkan. Daftar diperbarui setelah antrean menjalankannya.');
        $this->assertSame($customer->id, (int) DB::table('acs_devices')->where('genieacs_id', 'ZTE-NEW-4')->value('customer_id'));
    }
}
