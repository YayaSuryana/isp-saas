<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Jobs\SendPaymentReceipt;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * Tagihan & Kasir tab, receipts (PDF for staff and signed customer link),
 * and the WhatsApp receipt through MessageDriver.
 */
class InvoiceScreenTest extends PaymentTestCase
{
    private function payAtCashier(): Payment
    {
        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->post(route('billing.invoices.payments.store', $this->invoice), ['amount' => '150000', 'cash_account_id' => $this->cash->id, 'reference_number' => 'KAS-77']);

        return app(TenantContext::class)->run($this->tenant->id, fn () => Payment::query()->sole());
    }

    public function test_list_with_totals_filters_and_tabs(): void
    {
        $this->at('2026-12-15 09:00');
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->get(route('billing.index'))->assertOk()
            ->assertSeeText('Manajemen Tagihan & Kasir')->assertSeeText('INV-202612-00001')->assertSeeText('Budi Santoso')
            ->assertSeeText('Rp133.200')->assertSeeText('Rp120.000 + PPN 11%')->assertSeeText('Terlambat 5 hari')
            ->assertSeeText('Tagihan & Kasir')->assertSeeText('Wallet & Voucher');

        $this->get(route('billing.index', ['status' => 'paid']))->assertDontSeeText('INV-202612-00001');
        $this->get(route('billing.index', ['period' => '2026-11']))->assertDontSeeText('INV-202612-00001');
        $this->get(route('billing.index', ['q' => 'budi']))->assertSeeText('INV-202612-00001');

        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('billing.index'))->assertRedirect(route('billing.wallet.index'));
    }

    public function test_staff_receipt_pdf_and_signed_customer_link(): void
    {
        $payment = $this->payAtCashier();

        $pdf = $this->get(route('billing.payments.receipt', $payment))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('billing.payments.receipt', $payment))->assertForbidden();

        auth()->logout();
        $signed = URL::temporarySignedRoute('billing.receipts.public', now()->addDays(30), ['tenant' => $this->tenant->id, 'payment' => $payment->id]);
        $this->get($signed)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('billing.receipts.public', ['tenant' => $this->tenant->id, 'payment' => $payment->id]))->assertForbidden();
        $this->travel(31)->days();
        $this->get($signed)->assertForbidden();
    }

    public function test_whatsapp_receipt_is_sent_once_and_logged(): void
    {
        $payment = $this->payAtCashier();
        $job = new SendPaymentReceipt($this->tenant->id, $payment->id);

        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);

        /** @var FakeMessageDriver $driver */
        $driver = app(MessageDriver::class);
        $sent = $driver->sentTo('6281234567890');
        $this->assertCount(1, $sent, 'Job yang diulang tidak mengirim dua kali.');
        $this->assertStringContainsString('Invoice: INV-202612-00001', $sent[0]->body);
        $this->assertStringContainsString('Dibayar: Rp133.200', $sent[0]->body);
        $this->assertStringContainsString('Status: LUNAS', $sent[0]->body);
        $this->assertStringContainsString('WIB', $sent[0]->body);
        $this->assertMatchesRegularExpression('#/receipts/'.$this->tenant->id.'/'.$payment->id.'\?expires=\d+&signature=#', $sent[0]->body);

        $log = DB::table('notification_logs')->sole();
        $this->assertSame(['whatsapp', 'payment_receipt', 'sent', $this->invoice->id], [$log->channel, $log->template, $log->status, $log->invoice_id]);
    }
}
