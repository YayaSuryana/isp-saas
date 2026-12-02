<?php

namespace Tests\Feature\Helpdesk;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\Ticket;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Customer\CustomerScreenTestCase;

/**
 * Tickets (decisions TKT-A to TKT-E): code, branch, SLA and time left,
 * assignment, internal notes, GAMAS link, access, and branch scope.
 */
class TicketScreensTest extends CustomerScreenTestCase
{
    private Customer $budi;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(CarbonImmutable::parse('2026-12-14 08:00', 'Asia/Jakarta'));
        $this->budi = $this->customer(['name' => 'Budi Santoso', 'code' => 'CUST-00001', 'phone' => '0812-3456-7890']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function customer(array $attributes = []): Customer
    {
        return Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id, ...$attributes]);
    }

    private function categoryId(): int
    {
        return (int) DB::table('ticket_categories')->where('tenant_id', $this->tenant->id)->where('name', 'Gangguan koneksi')->value('id');
    }

    private function open(array $overrides = []): Ticket
    {
        $this->get(route('tickets.create'))->assertOk();
        $this->post(route('tickets.store'), [
            'customer_id' => $this->budi->id, 'category_id' => $this->categoryId(), 'priority' => 'critical',
            'subject' => 'Lampu LOS merah', 'description' => 'Sejak pukul 07.00.', ...$overrides,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return app(TenantContext::class)->run($this->tenant->id, fn () => Ticket::query()->latest('id')->firstOrFail());
    }

    public function test_helpdesk_opens_a_ticket_with_code_branch_and_sla(): void
    {
        $teknisi = $this->userWithRole(SystemRole::Teknisi, branch: $this->branchA, attributes: ['name' => 'Ahmad Dani']);
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $ticket = $this->open(['assigned_to' => $teknisi->id]);

        $this->assertSame(['TIK-00001', $this->branchA->id, 'open', $teknisi->id], [$ticket->code, $ticket->branch_id, $ticket->status, $ticket->assigned_to]);
        $this->assertSame('2026-12-14 05:00:00', $ticket->due_at->utc()->format('Y-m-d H:i:s'), 'Critical: 4 jam.');
        $this->assertSame(5, DB::table('ticket_categories')->where('tenant_id', $this->tenant->id)->count(), 'Kategori bawaan dibuat sekali.');
        $this->assertSame($ticket->id, $this->lastAudit('created', $ticket->getMorphClass())['auditable_id']);

        Carbon::setTestNow(CarbonImmutable::parse('2026-12-14 10:45', 'Asia/Jakarta'));
        $this->get(route('tickets.index'))->assertOk()
            ->assertSeeText('TIK-00001')->assertSeeText('Budi Santoso')->assertSeeText('Critical')->assertSeeText('Ahmad Dani')->assertSeeText('01:15 tersisa');
        $this->get(route('tickets.show', $ticket))->assertOk()->assertSeeText('Sisa 01:15')->assertSeeText('14 Des 2026 12:00 WIB');

        Carbon::setTestNow(CarbonImmutable::parse('2026-12-14 12:20', 'Asia/Jakarta'));
        $this->get(route('tickets.index', ['status' => 'late']))->assertOk()->assertSeeText('TIK-00001')->assertSeeText('Lewat 00:20');
        $this->assertSame('TIK-00002', $this->open(['priority' => 'normal'])->code);
    }

    public function test_status_priority_and_assignment(): void
    {
        $teknisi = $this->userWithRole(SystemRole::Teknisi, branch: $this->branchA);
        $otherBranchTeknisi = $this->userWithRole(SystemRole::Teknisi, branch: $this->branch());
        $this->signIn($this->userWithRole(SystemRole::Noc));
        $ticket = $this->open(['priority' => 'normal']);
        $this->assertSame('2026-12-15 01:00:00', $ticket->due_at->utc()->format('Y-m-d H:i:s'), 'Normal: 24 jam.');

        Carbon::setTestNow(CarbonImmutable::parse('2026-12-14 09:30', 'Asia/Jakarta'));
        $this->patch(route('tickets.update', $ticket), ['status' => 'in_progress', 'priority' => 'high', 'assigned_to' => $otherBranchTeknisi->id])
            ->assertSessionHasErrors(['assigned_to' => 'Pilih teknisi aktif di cabang tiket.']);
        $this->patch(route('tickets.update', $ticket), ['status' => 'in_progress', 'priority' => 'high', 'assigned_to' => $teknisi->id])->assertRedirect();

        $ticket->refresh();
        $this->assertSame(['in_progress', 'high', $teknisi->id, '2026-12-14 09:00:00', null], [$ticket->status, $ticket->priority, $ticket->assigned_to, $ticket->due_at->utc()->format('Y-m-d H:i:s'), $ticket->resolved_at], 'High: 8 jam dari waktu dibuat.');

        $this->patch(route('tickets.update', $ticket), ['status' => 'resolved', 'priority' => 'high', 'assigned_to' => $teknisi->id])->assertRedirect();
        $this->assertSame('2026-12-14 02:30:00', $ticket->refresh()->resolved_at->utc()->format('Y-m-d H:i:s'));
        $this->get(route('tickets.index', ['status' => 'resolved']))->assertSeeText('Selesai 14 Des 09:30');

        $this->patch(route('tickets.update', $ticket), ['status' => 'open', 'priority' => 'high', 'assigned_to' => $teknisi->id]);
        $this->assertNull($ticket->refresh()->resolved_at, 'Dibuka lagi.');
    }

    public function test_replies_and_internal_notes(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Helpdesk, attributes: ['name' => 'Dina']));
        $ticket = $this->open();

        $this->post(route('tickets.replies.store', $ticket), ['message' => 'Laporan diterima, teknisi menuju lokasi.'])->assertRedirect();
        $this->post(route('tickets.replies.store', $ticket), ['message' => 'Redaman ODP -34 dBm, cek drop cable.', 'is_internal' => '1'])->assertRedirect();
        $this->post(route('tickets.replies.store', $ticket), ['message' => ''])->assertSessionHasErrors(['message' => 'Tulis balasan atau catatan.']);

        $this->assertSame([false, true], DB::table('ticket_replies')->where('ticket_id', $ticket->id)->orderBy('id')->pluck('is_internal')->all());
        $this->get(route('tickets.show', $ticket))->assertOk()
            ->assertSeeTextInOrder(['Dina', 'Laporan diterima', 'Dina', 'Catatan internal', 'Redaman ODP']);
    }

    public function test_a_ticket_links_to_an_active_gamas_of_the_customers_area(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Noc));
        $ticket = $this->open();
        $gamas = Gamas::factory()->create(['tenant_id' => $this->tenant->id, 'area_id' => $this->areaA->id, 'status' => 'active', 'title' => 'Fiber putus Coblong']);
        $elsewhere = Gamas::factory()->create(['tenant_id' => $this->tenant->id, 'area_id' => Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id])->id, 'status' => 'active']);

        $this->get(route('tickets.show', $ticket))->assertSeeText('Fiber putus Coblong')->assertDontSeeText($elsewhere->title);
        $this->patch(route('tickets.update', $ticket), ['status' => 'open', 'priority' => 'critical', 'gamas_id' => $elsewhere->id])
            ->assertSessionHasErrors(['gamas_id' => 'Pilih GAMAS yang masih berlangsung di area pelanggan.']);
        $this->patch(route('tickets.update', $ticket), ['status' => 'open', 'priority' => 'critical', 'gamas_id' => $gamas->id])->assertRedirect();

        $this->assertSame($gamas->id, $ticket->refresh()->gamas_id);
        $this->get(route('tickets.show', $ticket))->assertSeeText('GAMAS: Fiber putus Coblong');
    }

    public function test_sla_hours_come_from_tenant_settings(): void
    {
        Setting::factory()->create(['tenant_id' => $this->tenant->id, 'group' => 'helpdesk', 'key' => 'sla_hours_critical', 'value' => '2']);
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->assertSame('2026-12-14 03:00:00', $this->open()->due_at->utc()->format('Y-m-d H:i:s'));
        $this->get(route('tickets.create'))->assertSeeText('Critical 2 jam, High 8 jam, Normal 24 jam.');
    }

    public function test_access_per_role_and_branch_scope(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));
        $ticket = $this->open();

        $this->signIn($this->userWithRole(SystemRole::Eksekutif));
        $this->get(route('tickets.show', $ticket))->assertOk()->assertDontSeeText('Penanganan')->assertDontSeeText('Tulis balasan');
        $this->patch(route('tickets.update', $ticket), ['status' => 'resolved', 'priority' => 'critical'])->assertForbidden();
        $this->get(route('tickets.create'))->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('tickets.index'))->assertForbidden();

        $other = $this->branch();
        $this->signIn($this->userWithRole(SystemRole::AdminCabang, branch: $other));
        $this->get(route('tickets.show', $ticket))->assertNotFound();
        $this->get(route('tickets.index'))->assertOk()->assertDontSeeText('TIK-00001');
        $this->post(route('tickets.store'), ['customer_id' => $this->budi->id, 'category_id' => $this->categoryId(), 'priority' => 'normal', 'subject' => 'x'])
            ->assertSessionHasErrors(['customer_id' => 'Pelanggan tidak ditemukan.']);
    }
}
