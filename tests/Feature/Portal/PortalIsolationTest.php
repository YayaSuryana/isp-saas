<?php

namespace Tests\Feature\Portal;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Device\Models\AcsDevice;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketCategory;
use Illuminate\Support\Facades\DB;

/**
 * Customer A never reaches customer B's data, in the same ISP or another:
 * every id of someone else is a 404, and nothing is written.
 */
class PortalIsolationTest extends PortalTestCase
{
    public function test_invoices_payments_devices_and_tickets_of_others_are_not_found(): void
    {
        $sariPayment = Payment::factory()->create(['tenant_id' => $this->tenant->id, 'invoice_id' => $this->sariInvoice->id, 'status' => 'success']);
        $sariOnt = AcsDevice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $this->sari->id]);
        $category = TicketCategory::factory()->create(['tenant_id' => $this->tenant->id]);
        $sariTicket = Ticket::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'customer_id' => $this->sari->id, 'category_id' => $category->id, 'code' => 'TIK-00900', 'status' => 'open']);

        $tonoInvoice = Invoice::factory()->create(['tenant_id' => $this->otherTenant->id, 'customer_id' => $this->tono->id, 'invoice_number' => 'INV-TONO-1', 'status' => 'unpaid']);
        $tonoOnt = AcsDevice::factory()->create(['tenant_id' => $this->otherTenant->id, 'customer_id' => $this->tono->id]);
        $tonoTicket = Ticket::factory()->create(['tenant_id' => $this->otherTenant->id, 'customer_id' => $this->tono->id, 'code' => 'TIK-00901', 'status' => 'open']);

        $this->asCustomer($this->budiAccount);

        foreach ([$this->sariInvoice->id, $tonoInvoice->id] as $invoiceId) {
            $this->nextRequest()->get(route('portal.invoices.show', $invoiceId))->assertNotFound();
            $this->nextRequest()->post(route('portal.invoices.pay', $invoiceId))->assertNotFound();
        }
        $this->nextRequest()->get(route('portal.payments.receipt', $sariPayment->id))->assertNotFound();

        foreach ([$sariOnt->id, $tonoOnt->id] as $ontId) {
            $this->nextRequest()->post(route('portal.devices.status', $ontId))->assertNotFound();
            $this->nextRequest()->put(route('portal.devices.wifi', $ontId), ['ssid' => 'Rumah', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertNotFound();
            $this->nextRequest()->post(route('portal.devices.reboot', $ontId))->assertNotFound();
        }

        foreach ([$sariTicket->code, $tonoTicket->code] as $code) {
            $this->nextRequest()->get(route('portal.tickets.show', $code))->assertNotFound();
            $this->nextRequest()->post(route('portal.tickets.reply', $code), ['message' => 'Halo'])->assertNotFound();
        }

        $this->assertSame(0, DB::table('payment_charges')->count());
        $this->assertSame(0, DB::table('ticket_replies')->count());
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'like', 'ont_%')->count());
    }

    public function test_lists_show_only_own_data(): void
    {
        $category = TicketCategory::factory()->create(['tenant_id' => $this->tenant->id]);
        Ticket::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'customer_id' => $this->sari->id, 'category_id' => $category->id, 'code' => 'TIK-00900', 'subject' => 'Tiket milik Sari']);
        AcsDevice::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $this->sari->id, 'serial_number' => 'SARI-ONT-1']);

        $this->asCustomer($this->budiAccount);

        $this->get(route('portal.invoices.index'))->assertOk()->assertDontSeeText('INV-SARI-1');
        $this->nextRequest()->get(route('portal.tickets.index'))->assertOk()->assertDontSeeText('Tiket milik Sari');
        $this->nextRequest()->get(route('portal.devices.index'))->assertOk()->assertDontSeeText('SARI-ONT-1')->assertSeeText('Belum ada perangkat');
        $this->nextRequest()->get(route('portal.account'))->assertOk()->assertSeeText('budi@mail.test')->assertDontSeeText('sari@mail.test');
    }
}
