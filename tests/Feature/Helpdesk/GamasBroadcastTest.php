<?php

namespace Tests\Feature\Helpdesk;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketCategory;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * GAMAS from the screens (decisions GMS-A to GMS-D): the web request only
 * queues work, the notice reaches the active customers of the area once,
 * cancel, recovery notice, linked tickets, and access.
 */
class GamasBroadcastTest extends BroadcastTestCase
{
    private function declare(array $overrides = []): Gamas
    {
        $this->post(route('tickets.gamas.store'), [
            'area_id' => $this->areaA->id, 'title' => 'Kabel fiber putus', 'description' => 'Tiang tertabrak truk.',
            'start_time' => '2026-12-14T07:45', 'estimated_resolve_time' => '2026-12-14T12:00', 'notify' => '1', ...$overrides,
        ])->assertRedirect();

        return app(TenantContext::class)->run($this->tenant->id, fn () => Gamas::query()->latest('id')->firstOrFail());
    }

    private function timed(callable $request): float
    {
        $started = microtime(true);
        $request();

        return microtime(true) - $started;
    }

    public function test_a_thousand_customers_get_the_notice_while_the_screens_stay_fast(): void
    {
        $this->customersInArea(1000);
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $seconds = $this->timed(fn () => $this->declare());
        $this->assertLessThan(2.0, $seconds, 'Menetapkan GAMAS hanya mengantre pekerjaan.');
        $gamas = app(TenantContext::class)->run($this->tenant->id, fn () => Gamas::query()->sole());
        $this->assertSame(['active', '2026-12-14 00:45:00'], [$gamas->status, $gamas->start_time->utc()->format('Y-m-d H:i:s')], 'Jam diisi dalam WIB.');
        $this->assertSame(0, DB::table('notification_logs')->count(), 'Daftar penerima disusun di job, bukan di request.');

        $this->work();
        $this->work();
        $this->assertSame(1000, DB::table('notification_logs')->where('gamas_id', $gamas->id)->count());
        $this->assertCount(50, $this->messages->sent());

        foreach ([route('tickets.gamas.show', $gamas), route('tickets.index'), route('tickets.gamas.index')] as $url) {
            $response = null;
            $seconds = $this->timed(function () use ($url, &$response) {
                $response = $this->get($url);
            });
            $response->assertOk();
            $this->assertLessThan(2.0, $seconds, "{$url} saat siaran berjalan.");
        }

        $this->get(route('tickets.gamas.show', $gamas))->assertSeeText('Mengirim')->assertSeeText('50 terkirim dari 1.000')->assertSeeText('950 menunggu')->assertSeeText('Batalkan siaran');
        $this->get(route('tickets.index'))->assertSeeText('GAMAS berlangsung')->assertSeeText('Dampak 1.000 pelanggan');

        $this->drain();
        $this->assertCount(1000, $this->messages->sent());
        $this->assertCount(1000, array_unique(array_map(fn ($message) => $message->recipient, $this->messages->sent())));
        $this->assertStringContainsString('sejak 14 Des 2026 07:45 WIB', $this->messages->sent()[0]->body);
    }

    public function test_only_active_customers_of_the_area_are_notified_and_missing_numbers_are_skipped(): void
    {
        $this->customersInArea(3);
        $this->customersInArea(2, phone: fn () => null);
        $this->customersInArea(2, status: 'isolated');
        $other = Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id]);
        $this->customersInArea(2, $other->id);
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $gamas = $this->declare();
        $this->drain();

        $this->assertSame(['sent' => 3, 'skipped' => 2], DB::table('notification_logs')->where('gamas_id', $gamas->id)
            ->selectRaw('status, count(*) as n')->groupBy('status')->orderBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n)->all());
        $this->assertCount(3, $this->messages->sent());
    }

    public function test_cancel_then_recovery_reaches_only_those_who_got_the_outage_notice(): void
    {
        $this->helpdeskSetting('broadcast_batch_size', '10');
        $this->customersInArea(25);
        $noc = $this->userWithRole(SystemRole::Noc);
        $this->signIn($noc);
        $gamas = $this->declare();
        $this->work();
        $this->work();

        $broadcast = DB::table('notification_broadcasts')->sole();
        $this->post(route('tickets.gamas.broadcasts.cancel', [$gamas->id, $broadcast->id]))->assertRedirect();
        $this->drain();
        $this->assertCount(10, $this->messages->sent());

        $ticket = app(TenantContext::class)->run($this->tenant->id, fn () => Ticket::factory()->create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'customer_id' => $this->customersInArea(1)[0],
            'category_id' => TicketCategory::factory()->create(['tenant_id' => $this->tenant->id])->id, 'assigned_to' => null,
            'priority' => 'high', 'status' => 'in_progress', 'gamas_id' => $gamas->id,
        ]));

        $this->later(3600);
        $this->post(route('tickets.gamas.resolve', $gamas), ['notify' => '1'])->assertRedirect()
            ->assertSessionHas('status', 'GAMAS ditandai pulih. 1 tiket terkait diselesaikan. Pemberitahuan pulih dikirim bertahap.');
        $this->drain();

        $recovered = array_slice($this->messages->sent(), 10);
        $this->assertCount(10, $recovered, 'Hanya 10 pelanggan yang sempat menerima pemberitahuan gangguan.');
        $this->assertSame(
            array_map(fn ($message) => $message->recipient, array_slice($this->messages->sent(), 0, 10)),
            array_map(fn ($message) => $message->recipient, $recovered),
        );
        $resolvedAt = CarbonImmutable::parse(DB::table('gamas')->value('resolved_at'), 'UTC')->setTimezone('Asia/Jakarta');
        $this->assertStringContainsString('sudah diatasi pukul '.$resolvedAt->locale('id')->translatedFormat('j M Y H:i').' WIB', $recovered[0]->body);
        $this->assertSame(['resolved', 'resolved'], [DB::table('gamas')->value('status'), DB::table('tickets')->where('id', $ticket->id)->value('status')]);
        $this->assertSame('Diselesaikan otomatis: gangguan massal "Kabel fiber putus" sudah pulih.', DB::table('ticket_replies')->where('ticket_id', $ticket->id)->value('message'));

        $this->post(route('tickets.gamas.resolve', $gamas), ['notify' => '1']);
        $this->drain();
        $this->assertCount(20, $this->messages->sent(), 'Menandai pulih dua kali tidak mengirim ulang.');
    }

    public function test_without_notice_nothing_is_sent(): void
    {
        $this->customersInArea(3);
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $gamas = $this->declare(['notify' => '0']);
        $this->post(route('tickets.gamas.resolve', $gamas), ['notify' => '1']);
        $this->drain();

        $this->assertSame([0, 0], [count($this->messages->sent()), DB::table('notification_broadcasts')->count()]);
    }

    public function test_a_lost_prepare_job_is_picked_up_by_the_watchdog(): void
    {
        $this->customersInArea(3);
        $this->signIn($this->userWithRole(SystemRole::Noc));
        $this->declare();
        DB::table('jobs')->delete();

        $this->later(301);
        $this->artisan('helpdesk:broadcasts-resume')->expectsOutputToContain('1 disiapkan ulang')->assertSuccessful();
        $this->drain();

        $this->assertCount(3, $this->messages->sent());
    }

    public function test_access_and_validation(): void
    {
        $gamas = Gamas::factory()->create(['tenant_id' => $this->tenant->id, 'area_id' => $this->areaA->id, 'status' => 'active']);

        $this->signIn($this->userWithRole(SystemRole::Eksekutif));
        $this->get(route('tickets.gamas.show', $gamas))->assertOk()->assertDontSeeText('Tandai pulih');
        $this->get(route('tickets.gamas.create'))->assertForbidden();
        $this->post(route('tickets.gamas.resolve', $gamas))->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Noc));
        $this->post(route('tickets.gamas.store'), ['area_id' => 999, 'title' => '', 'start_time' => '2026-12-14T09:00', 'estimated_resolve_time' => '2026-12-14T08:00'])
            ->assertSessionHasErrors([
                'area_id' => 'Area tidak ditemukan atau tidak aktif.',
                'title' => 'Judul gangguan wajib diisi.',
                'estimated_resolve_time' => 'Perkiraan pulih harus setelah waktu mulai.',
            ]);

        $otherBranch = $this->branch();
        $otherArea = Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $otherBranch->id]);
        $foreign = Gamas::factory()->create(['tenant_id' => $this->tenant->id, 'area_id' => $otherArea->id]);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang, branch: $this->branchA));
        $this->get(route('tickets.gamas.show', $foreign))->assertNotFound();
        $this->get(route('tickets.gamas.index'))->assertOk()->assertSeeText($gamas->title)->assertDontSeeText($foreign->title);

    }
}
