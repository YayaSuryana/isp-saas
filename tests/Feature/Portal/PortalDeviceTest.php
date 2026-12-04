<?php

namespace Tests\Feature\Portal;

use App\Modules\Device\Http\Controllers\Portal\DeviceController;
use App\Modules\Device\Integrations\AcsDevice as AcsDeviceRecord;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\FakeAcsDriver;
use App\Modules\Device\Integrations\WifiSettings;
use App\Modules\Device\Models\AcsDevice;
use App\Modules\Device\Services\OntActions;
use App\Shared\Integrations\RecordedCall;
use App\Shared\Integrations\TimeoutException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * Perangkat (PRT-F): Budi's ONT, live status, Wi-Fi and restart through the
 * AcsDriver, all in the audit trail as a portal action, with rate limits.
 */
class PortalDeviceTest extends PortalTestCase
{
    private AcsDevice $ont;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ont = AcsDevice::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $this->budi->id, 'internet_service_id' => $this->service->id,
            'genieacs_id' => 'ZTE-F609-1', 'serial_number' => 'ZTEGC8912440', 'mac_address' => '48:8a:d2:bc:90:11',
            'vendor' => 'ZTE', 'product_class' => 'F609', 'last_inform_at' => now()->subMinutes(2),
        ]);
        $this->fake()->addDevice(new AcsDeviceRecord('ZTE-F609-1', 'ZTEGC8912440', 'ZTE', 'F609', lastInformAt: now()->subMinute()->toDateTimeImmutable()), online: true, ssid: 'Budi_Home');
        $this->asCustomer($this->budiAccount);
    }

    private function fake(): FakeAcsDriver
    {
        return app(AcsDriver::class);
    }

    private function changeWifi(string $ssid = 'Budi_Baru', string $password = 'sandiwifi123'): TestResponse
    {
        return $this->nextRequest()->put(route('portal.devices.wifi', $this->ont->id), ['ssid' => $ssid, 'password' => $password, 'password_confirmation' => $password]);
    }

    public function test_the_page_shows_the_ont_and_a_restart_confirmation(): void
    {
        $this->get(route('portal.devices.index'))->assertOk()
            ->assertSeeText('ZTE F609')->assertSeeText('ZTEGC8912440')->assertSeeText('48:8A:D2:BC:90:11')->assertSeeText('Online')
            ->assertSee('<dialog class="isp-dialog" id="restart-'.$this->ont->id.'"', false)
            ->assertSeeText('Restart perangkat?');
        $this->fake()->assertNotCalled('deviceStatus');
    }

    public function test_status_check_reads_the_ont_and_shows_the_ssid(): void
    {
        $this->post(route('portal.devices.status', $this->ont->id))->assertRedirect(route('portal.devices.index'));

        $this->nextRequest()->get(route('portal.devices.index'))->assertSeeText('Budi_Home')->assertSeeText('Dibaca langsung dari perangkat barusan.');
        $this->assertSame(['via' => 'portal', 'customer_id' => $this->budi->id], array_intersect_key($this->lastAudit('ont_status_checked', $this->ont->getMorphClass())['new'], ['via' => 1, 'customer_id' => 1]));
    }

    public function test_wifi_change_goes_to_the_acs_and_the_audit_without_the_password(): void
    {
        $this->changeWifi()->assertRedirect(route('portal.devices.index'))->assertSessionHas('status');

        $this->fake()->assertCalled('setWifi', fn (RecordedCall $call): bool => $call->arguments[0] === 'ZTE-F609-1'
            && $call->arguments[1] instanceof WifiSettings && $call->arguments[1]->ssid === 'Budi_Baru' && $call->arguments[1]->password === 'sandiwifi123');
        $audit = $this->lastAudit(OntActions::WIFI_CHANGED, $this->ont->getMorphClass());
        $this->assertNull($audit['user_id']);
        $this->assertSame(['Budi_Baru', true, 'portal', $this->budi->id], [$audit['new']['ssid'], $audit['new']['wifi_password_changed'], $audit['new']['via'], $audit['new']['customer_id']]);
        $this->assertStringNotContainsString('sandiwifi123', (string) DB::table('audit_logs')->pluck('new_values')->implode(' '));
    }

    public function test_wifi_validation(): void
    {
        $this->changeWifi('', 'pendek')->assertSessionHasErrors(['ssid', 'password']);
        $this->fake()->assertNotCalled('setWifi');
    }

    public function test_wifi_changes_are_limited_per_hour(): void
    {
        foreach (range(1, DeviceController::WIFI_LIMIT) as $i) {
            $this->changeWifi("Budi_{$i}")->assertSessionHas('status');
        }

        $this->changeWifi('Budi_lagi')->assertSessionHasErrors('portal');
        $this->assertCount(DeviceController::WIFI_LIMIT, $this->fake()->calls('setWifi'));

        $this->at('2026-12-05 10:01');
        $this->changeWifi('Budi_lagi')->assertSessionHas('status');
    }

    public function test_restart_is_audited_and_limited(): void
    {
        foreach (range(1, DeviceController::REBOOT_LIMIT) as $i) {
            $this->nextRequest()->post(route('portal.devices.reboot', $this->ont->id))->assertSessionHas('status', 'Perangkat sedang restart. Internet terputus sekitar 1 sampai 3 menit.');
        }

        $this->nextRequest()->post(route('portal.devices.reboot', $this->ont->id))->assertSessionHasErrors('portal');
        $this->assertCount(DeviceController::REBOOT_LIMIT, $this->fake()->calls('reboot'));
        $this->assertSame(DeviceController::REBOOT_LIMIT, DB::table('audit_logs')->where('action', OntActions::REBOOTED)->whereNull('user_id')->count());
    }

    public function test_an_acs_error_is_explained_and_not_counted(): void
    {
        $this->fake()->failNext('reboot', new TimeoutException('GenieACS lambat'));

        $this->post(route('portal.devices.reboot', $this->ont->id))->assertSessionHasErrors(['portal' => 'Perintah restart belum terkirim. Coba lagi beberapa saat lagi.']);
        $this->assertSame(0, DB::table('audit_logs')->where('action', OntActions::REBOOTED)->count());
    }

    public function test_restart_needs_post(): void
    {
        $this->get(route('portal.devices.index').'/'.$this->ont->id.'/restart')->assertStatus(405);
    }
}
