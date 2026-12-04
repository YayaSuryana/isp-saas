<?php

namespace Tests\Feature\Portal;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Helpdesk\Http\Controllers\Portal\TicketController;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketCategory;
use App\Modules\Helpdesk\Models\TicketReply;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * Bantuan (PRT-G): a ticket from the portal lands in the Helpdesk queue;
 * the customer reads public replies, never internal notes, and replies.
 */
class PortalTicketTest extends PortalTestCase
{
    private TicketCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = TicketCategory::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Gangguan koneksi']);
        $this->asCustomer($this->budiAccount);
    }

    private function createTicket(string $subject = 'Internet mati sejak pagi'): TestResponse
    {
        return $this->nextRequest()->post(route('portal.tickets.store'), ['category_id' => $this->category->id, 'subject' => $subject, 'description' => "Lampu LOS merah.\nSudah restart modem."]);
    }

    public function test_a_new_ticket_reaches_the_helpdesk_queue(): void
    {
        $this->get(route('portal.tickets.create'))->assertOk()->assertSeeText('Gangguan koneksi')->assertSeeText('Coba dulu sebelum melapor');

        $this->createTicket()->assertRedirect(route('portal.tickets.show', 'TIK-00001'));

        $ticket = DB::table('tickets')->sole();
        $this->assertSame(
            [$this->tenant->id, $this->branchA->id, $this->budi->id, 'normal', 'open', null],
            [$ticket->tenant_id, $ticket->branch_id, $ticket->customer_id, $ticket->priority, $ticket->status, $ticket->assigned_to],
        );
        $this->assertNotNull($ticket->due_at);
        $audit = $this->lastAudit('created', (new Ticket)->getMorphClass());
        $this->assertSame([null, 'portal', $this->budi->id], [$audit['user_id'], $audit['new']['via'], $audit['new']['customer_id']]);

        $this->actingAs($this->userWithRole(SystemRole::Helpdesk), 'web')->nextRequest()
            ->get(route('tickets.index'))->assertOk()->assertSeeText('TIK-00001')->assertSeeText('Internet mati sejak pagi');
    }

    public function test_validation_and_hourly_limit(): void
    {
        $this->nextRequest()->post(route('portal.tickets.store'), ['category_id' => 9999, 'subject' => '', 'description' => ''])
            ->assertSessionHasErrors(['category_id', 'subject', 'description']);

        foreach (range(1, TicketController::CREATE_LIMIT) as $i) {
            $this->createTicket("Tiket {$i}")->assertSessionHas('status');
        }
        $this->createTicket('Satu lagi')->assertSessionHasErrors('portal');
        $this->assertSame(TicketController::CREATE_LIMIT, DB::table('tickets')->count());
    }

    public function test_the_customer_sees_public_replies_only_and_can_reply(): void
    {
        $this->createTicket();
        $ticket = DB::table('tickets')->sole();
        $cs = $this->userWithRole(SystemRole::Helpdesk, attributes: ['name' => 'Dina CS']);
        TicketReply::factory()->create(['tenant_id' => $this->tenant->id, 'ticket_id' => $ticket->id, 'user_id' => $cs->id, 'message' => 'Teknisi kami meluncur.', 'is_internal' => false]);
        TicketReply::factory()->create(['tenant_id' => $this->tenant->id, 'ticket_id' => $ticket->id, 'user_id' => $cs->id, 'message' => 'Pelanggan ini sering telat bayar.', 'is_internal' => true]);
        DB::table('tickets')->where('id', $ticket->id)->update(['status' => 'in_progress', 'field_status' => 'en_route']);

        $this->nextRequest()->get(route('portal.tickets.show', $ticket->code))->assertOk()
            ->assertSeeText('Dina CS')->assertSeeText('Teknisi kami meluncur.')
            ->assertDontSeeText('Pelanggan ini sering telat bayar.')
            ->assertSeeText('Sedang ditangani')->assertSeeText('Teknisi: Berangkat.');

        $this->nextRequest()->post(route('portal.tickets.reply', $ticket->code), ['message' => 'Baik, saya tunggu di rumah.'])
            ->assertRedirect(route('portal.tickets.show', $ticket->code).'#percakapan');

        $reply = DB::table('ticket_replies')->latest('id')->first();
        $this->assertSame([null, $this->budi->id, false], [$reply->user_id, $reply->customer_id, (bool) $reply->is_internal]);

        $this->actingAs($cs, 'web')->nextRequest()->get(route('tickets.show', $ticket->id))->assertOk()
            ->assertSeeText('Baik, saya tunggu di rumah.')->assertSeeText('Pelanggan, lewat portal');
    }

    public function test_a_resolved_ticket_takes_no_more_replies(): void
    {
        $this->createTicket();
        $ticket = DB::table('tickets')->sole();
        DB::table('tickets')->where('id', $ticket->id)->update(['status' => 'resolved', 'resolved_at' => now()]);

        $this->nextRequest()->get(route('portal.tickets.show', $ticket->code))->assertOk()->assertSeeText('Tiket ini sudah selesai.');
        $this->nextRequest()->post(route('portal.tickets.reply', $ticket->code), ['message' => 'Masih mati'])->assertSessionHasErrors('portal');
        $this->assertSame(0, DB::table('ticket_replies')->count());
        $this->nextRequest()->get(route('portal.tickets.index'))->assertOk()->assertSeeText('Riwayat tiket');
    }

    public function test_a_reply_needs_exactly_one_author(): void
    {
        $this->createTicket();
        $ticketId = DB::table('tickets')->value('id');

        $this->expectException(QueryException::class);
        DB::table('ticket_replies')->insert(['tenant_id' => $this->tenant->id, 'ticket_id' => $ticketId, 'message' => 'tanpa penulis', 'is_internal' => false, 'created_at' => now(), 'updated_at' => now()]);
    }
}
