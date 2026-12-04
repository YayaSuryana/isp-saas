<?php

namespace Tests\Feature\Teknisi;

use App\Modules\Device\Integrations\AcsDevice as AcsDeviceRecord;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\FakeAcsDriver;
use App\Modules\Device\Models\AcsDevice;
use App\Modules\Device\Services\CustomerOnts;
use App\Modules\Device\Services\OntActions;
use App\Modules\Helpdesk\Models\Ticket;
use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RecordedCall;
use Illuminate\Support\Facades\DB;

/**
 * ONT actions from the ticket (S4.7): live status check and reboot through
 * the AcsDriver (fake here), with a confirmation on the page, and both in
 * the audit trail.
 */
class FieldDeviceTest extends FieldTestCase
{
    private Ticket $ticket;

    private AcsDevice $ont;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ticket = $this->ticket();
        $this->ont = AcsDevice::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $this->budi->id, 'internet_service_id' => $this->budiService->id,
            'genieacs_id' => 'ZTE-F670L-1', 'serial_number' => 'ZTEGC8A1B2C3', 'vendor' => 'ZTE', 'product_class' => 'F670L',
            'last_inform_at' => now()->subHours(2),
        ]);
        $this->fake()->addDevice(new AcsDeviceRecord('ZTE-F670L-1', 'ZTEGC8A1B2C3', 'ZTE', 'F670L', lastInformAt: now()->subMinute()->toDateTimeImmutable()), online: true);
    }

    private function fake(): FakeAcsDriver
    {
        return app(AcsDriver::class);
    }

    public function test_the_device_tab_shows_the_stored_state_and_a_reboot_confirmation(): void
    {
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.tickets.show', $this->ticket->code))->assertOk()
            ->assertSeeText('ONT pelanggan')->assertSeeText('ZTEGC8A1B2C3')->assertSeeText('Offline')
            ->assertSeeText('Dari sinkron terakhir')
            ->assertSee('<dialog class="isp-dialog" id="reboot-'.$this->ont->id.'"', false)
            ->assertSeeText('Reboot ONT ZTEGC8A1B2C3?');
        $this->fake()->assertNotCalled('deviceStatus');
    }

    public function test_status_check_reads_genieacs_and_is_audited(): void
    {
        $this->signIn($this->teknisi);

        $this->post(route('teknisi.onts.status', [$this->ticket->code, $this->ont->id]))
            ->assertRedirect(route('teknisi.tickets.show', $this->ticket->code).'#perangkat')
            ->assertSessionHas('status', 'ZTEGC8A1B2C3: online.');
        $this->fake()->assertCalled('deviceStatus', times: 1);

        $audit = $this->lastAudit(CustomerOnts::STATUS_CHECKED, $this->ont->getMorphClass());
        $this->assertSame([$this->teknisi->id, $this->ont->id, true], [$audit['user_id'], $audit['auditable_id'], $audit['new']['online']]);

        $this->followingRedirects()->post(route('teknisi.onts.status', [$this->ticket->code, $this->ont->id]))
            ->assertSeeText('Online')->assertSeeText('Dibaca langsung dari GenieACS barusan.');
    }

    public function test_reboot_is_sent_and_audited(): void
    {
        $this->signIn($this->teknisi);

        $this->post(route('teknisi.onts.reboot', [$this->ticket->code, $this->ont->id]))
            ->assertRedirect()->assertSessionHas('status', 'ONT sedang di-reboot; koneksi pelanggan putus 1–3 menit.');
        $this->fake()->assertCalled('reboot', fn (RecordedCall $call): bool => $call->arguments === ['ZTE-F670L-1'], 1);
        $this->assertSame($this->teknisi->id, $this->lastAudit(OntActions::REBOOTED, $this->ont->getMorphClass())['user_id']);
    }

    public function test_a_driver_failure_is_shown_and_not_audited(): void
    {
        $this->signIn($this->teknisi);
        $this->fake()->failAlways(new ConnectionFailedException('GenieACS tidak terjangkau.'));

        $this->post(route('teknisi.onts.status', [$this->ticket->code, $this->ont->id]))
            ->assertSessionHasErrors(['ont' => 'Status ONT tidak terbaca: GenieACS tidak terjangkau.']);
        $this->post(route('teknisi.onts.reboot', [$this->ticket->code, $this->ont->id]))
            ->assertSessionHasErrors(['ont' => 'Reboot tidak dikirim: GenieACS tidak terjangkau.']);

        $this->assertSame(0, DB::table('audit_logs')->whereIn('action', [CustomerOnts::STATUS_CHECKED, OntActions::REBOOTED])->count());
        $this->followingRedirects()->post(route('teknisi.onts.status', [$this->ticket->code, $this->ont->id]))
            ->assertSeeText('Status ONT tidak terbaca: GenieACS tidak terjangkau.');
    }
}
