<?php

namespace Tests\Feature\Teknisi;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketReply;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Taskboard and ticket detail of the technician (S4.7,
 * teknisi-taskboard.png and teknisi-detail.png).
 */
class TaskboardTest extends FieldTestCase
{
    public function test_today_and_later_tickets_most_urgent_first(): void
    {
        $this->ticket(['code' => 'TIK-00027', 'priority' => 'normal', 'due_at' => CarbonImmutable::parse('2026-12-15 09:00', 'Asia/Jakarta')->utc(), 'subject' => 'Adaptor ONT rusak']);
        $this->ticket(['code' => 'TIK-00024', 'priority' => 'high', 'due_at' => now()->addMinutes(220), 'subject' => 'Koneksi lambat malam hari']);
        $this->ticket(['code' => 'TIK-00021', 'status' => 'in_progress', 'field_status' => 'working']);
        $this->ticket(['code' => 'TIK-00019', 'priority' => 'high', 'due_at' => now()->subMinutes(20), 'subject' => 'Sudah lewat SLA']);
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.index'))->assertOk()
            ->assertSeeTextInOrder(['Hari ini (3)', 'TIK-00019', 'Lewat 00:20', 'TIK-00021', 'Sisa 01:15', 'Mengerjakan', 'Lanjutkan pengerjaan', 'TIK-00024', 'Sisa 03:40', 'Mulai kerjakan', 'Mendatang (1)', 'TIK-00027', 'Besok 09.00'])
            ->assertSeeText('Budi Santoso')->assertSeeText('CUST-00112 · Home Fiber 20 Mbps')
            ->assertSeeText('ODP-ANT-012')->assertSeeText('Jl. Purwakarta No. 41, Antapani Kidul')
            ->assertSee('href="tel:+6281220345567"', false)
            ->assertSeeText('1 Critical · 2 High · 1 Normal');
    }

    public function test_status_and_priority_filters_and_search(): void
    {
        $this->ticket(['code' => 'TIK-00021', 'status' => 'in_progress']);
        $this->ticket(['code' => 'TIK-00024', 'priority' => 'high']);
        $siti = $this->connect(null, attributes: ['name' => 'Siti Aminah']);
        $this->ticket(['code' => 'TIK-00027', 'priority' => 'normal', 'customer_id' => $siti->id]);
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.index', ['status' => 'in_progress']))->assertOk()
            ->assertSeeText('TIK-00021')->assertDontSeeText('TIK-00024')->assertSeeText('In Progress (1)')->assertSeeText('Aktif (3)');
        $this->get(route('teknisi.index', ['priority' => 'high']))->assertOk()
            ->assertSeeText('TIK-00024')->assertDontSeeText('TIK-00021')->assertDontSeeText('TIK-00027');
        $this->get(route('teknisi.index', ['q' => 'siti']))->assertOk()
            ->assertSeeText('TIK-00027')->assertDontSeeText('TIK-00021');
        $this->get(route('teknisi.index', ['q' => 'tidak ada']))->assertOk()
            ->assertSeeText('Tidak ada tiket yang cocok');
    }

    public function test_resolved_today_counts_and_sla_on_time(): void
    {
        $this->ticket(['code' => 'TIK-00030', 'status' => 'resolved', 'resolved_at' => now()->subHour(), 'due_at' => now()]);
        $this->ticket(['code' => 'TIK-00031', 'status' => 'resolved', 'resolved_at' => now()->subMinutes(10), 'due_at' => now()->subMinutes(30)]);
        $this->ticket(['code' => 'TIK-00032', 'status' => 'resolved', 'resolved_at' => now()->subDay(), 'due_at' => now()->subDay()]);
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.index'))->assertOk()
            ->assertSeeText('Selesai hari ini (2)')->assertSeeText('1 dari 2 dalam batas SLA')->assertDontSeeText('TIK-00030');
        $this->get(route('teknisi.index', ['status' => 'resolved']))->assertOk()
            ->assertSeeTextInOrder(['TIK-00031', 'TIK-00030'])->assertDontSeeText('TIK-00032');
    }

    public function test_active_gamas_of_the_area_is_shown(): void
    {
        Gamas::factory()->create(['tenant_id' => $this->tenant->id, 'area_id' => $this->areaA->id, 'status' => 'active', 'title' => 'Kabel feeder putus', 'start_time' => now()->subMinutes(20)]);
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.index'))->assertOk()->assertSeeText('GAMAS aktif')->assertSeeText('Kabel feeder putus')->assertSeeText('Area Coblong');
        $this->get(route('teknisi.gamas'))->assertOk()->assertSeeText('Kabel feeder putus')->assertSeeText('07.40 WIB');
    }

    public function test_detail_shows_customer_location_conversation_and_device(): void
    {
        $ticket = $this->ticket(['description' => 'Sejak pukul 07.00.']);
        $helpdesk = $this->userWithRole(SystemRole::Helpdesk, attributes: ['name' => 'Rina']);
        TicketReply::factory()->create(['tenant_id' => $this->tenant->id, 'ticket_id' => $ticket->id, 'user_id' => $helpdesk->id, 'message' => 'Pelanggan melapor internet mati.']);
        TicketReply::factory()->create(['tenant_id' => $this->tenant->id, 'ticket_id' => $ticket->id, 'user_id' => $helpdesk->id, 'message' => 'Cek kabel drop.', 'is_internal' => true]);
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.tickets.show', $ticket->code))->assertOk()
            ->assertSeeText('Tiket '.$ticket->code)->assertSeeText('Gangguan koneksi · Cabang Bandung')
            ->assertSeeText('Sisa 01:15')->assertSeeText('Batas SLA 14 Des, 09.15 WIB')
            ->assertSee('href="tel:+6281220345567"', false)->assertSee('href="https://wa.me/6281220345567"', false)
            ->assertSeeText('ODP-ANT-012')->assertSeeText('ODP pelanggan')
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query='.self::LAT.','.self::LNG, false)
            ->assertSeeTextInOrder(['Rina', 'Pelanggan melapor internet mati.', 'Rina', 'Catatan internal', 'Cek kabel drop.'])
            ->assertSeeText('nus00112')->assertSeeText('SV-00112')->assertSeeText('RTR-BDG')->assertSeeText('HF-20M')
            ->assertSeeText('Isi tindakan lapangan');
    }

    public function test_detail_offers_the_nearest_odp_when_the_customer_is_not_connected(): void
    {
        $siti = $this->connect(null, attributes: ['name' => 'Siti Aminah']);
        $ticket = $this->ticket(['customer_id' => $siti->id]);
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.tickets.show', $ticket->code))->assertOk()
            ->assertSeeText('ODP-ANT-012')->assertSeeText('ODP terdekat yang masih punya port');
    }

    public function test_distance_from_the_phone_is_measured_by_postgis(): void
    {
        $ticket = $this->ticket();
        $phone = [self::LAT, self::LNG + 0.0030];
        $this->signIn($this->teknisi);

        $response = $this->postJson(route('teknisi.tickets.distance', $ticket->code), ['latitude' => $phone[0], 'longitude' => $phone[1]])->assertOk();

        $this->assertDistance(self::haversine($phone[0], $phone[1], self::LAT, self::LNG), $response->json('customer'), 'Ke rumah pelanggan.');
        $this->assertDistance(self::haversine($phone[0], $phone[1], self::LAT + 0.0005, self::LNG + 0.0005), $response->json('odp'), 'Ke ODP pelanggan.');
        $this->assertSame('ODP-ANT-012', $response->json('odpCode'));
        $this->assertMatchesRegularExpression('/^Rumah pelanggan 33\d m dari posisi Anda, ODP-ANT-012 \d+ m\.$/', $response->json('text'));

        $this->postJson(route('teknisi.tickets.distance', $ticket->code), ['latitude' => 120, 'longitude' => 0])->assertUnprocessable();
        $this->assertSame(0, DB::table('audit_logs')->where('new_values', 'like', '%'.$phone[0].'%')->count(), 'Posisi teknisi tidak disimpan.');
    }

    public function test_distance_needs_a_mapped_customer(): void
    {
        $unmapped = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id]);
        $ticket = $this->ticket(['customer_id' => $unmapped->id]);
        $this->signIn($this->teknisi);

        $this->postJson(route('teknisi.tickets.distance', $ticket->code), ['latitude' => self::LAT, 'longitude' => self::LNG])
            ->assertUnprocessable()->assertJsonPath('message', 'Lokasi pelanggan belum dipetakan, jarak tidak bisa dihitung.');
        $this->get(route('teknisi.tickets.show', $ticket->code))->assertOk()->assertSeeText('Lokasi pelanggan belum dipetakan');
    }
}
