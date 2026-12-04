<?php

namespace Tests\Feature\Portal;

use App\Modules\Billing\Integrations\FakePaymentGateway;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Network\Services\RadiusProvisioner;
use App\Shared\Integrations\ConnectionFailedException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Beranda and Tagihan & Pembayaran (PRT-E): the nearest invoice, Bayar
 * through PaymentGateway (one live charge per invoice), the Fake checkout
 * page that settles the invoice through the real webhook, the isolated
 * service opening again, and receipts.
 */
class PortalBillingTest extends PortalTestCase
{
    private function gatewayCalls(): int
    {
        return count(app(PaymentGateway::class)->calls('createCharge'));
    }

    private function isolateBudi(): void
    {
        app(RadiusProvisioner::class)->syncTenants($this->tenant->id);
        $this->at('2026-12-14 01:05');
        Artisan::call('billing:isolate');
        $this->assertSame('isolated', DB::table('internet_services')->where('id', $this->service->id)->value('status'));
        $this->at('2026-12-14 09:00');
    }

    public function test_home_shows_package_status_and_the_nearest_invoice(): void
    {
        $this->asCustomer($this->budiAccount)->get(route('portal.home'))->assertOk()
            ->assertSeeText('Home Fiber 20 Mbps')
            ->assertSeeText('Layanan aktif')
            ->assertSeeText('Rp133.200')
            ->assertSeeText('Jatuh tempo 10 Des 2026')
            ->assertSeeText($this->invoice->invoice_number)
            ->assertSee('action="'.route('portal.invoices.pay', $this->invoice->id).'"', false)
            ->assertDontSeeText('INV-SARI-1');
    }

    public function test_home_without_unpaid_invoice_says_so(): void
    {
        DB::table('invoices')->where('id', $this->invoice->id)->update(['status' => 'paid', 'paid_at' => now()]);

        $this->asCustomer($this->budiAccount)->get(route('portal.home'))->assertOk()
            ->assertSeeText('Tidak ada tagihan yang belum dibayar.')
            ->assertDontSee(route('portal.invoices.pay', $this->invoice->id));
    }

    public function test_invoice_list_and_detail(): void
    {
        $this->asCustomer($this->budiAccount);

        $this->get(route('portal.invoices.index'))->assertOk()
            ->assertSeeText('Belum dibayar')->assertSeeText('Home Fiber 20 Mbps, Desember 2026')->assertSeeText('Belum ada pembayaran');

        $this->nextRequest()->get(route('portal.invoices.show', $this->invoice->id))->assertOk()
            ->assertSeeText('Biaya layanan')->assertSeeText('Rp120.000')
            ->assertSeeText('Pajak')->assertSeeText('Rp13.200')
            ->assertSeeText('Bayar Rp133.200');
    }

    public function test_pay_creates_one_charge_and_reuses_it(): void
    {
        $this->asCustomer($this->budiAccount);

        $first = $this->post(route('portal.invoices.pay', $this->invoice->id));
        $charge = DB::table('payment_charges')->sole();
        $first->assertRedirect(route('billing.fake-checkout.show', $charge->reference));
        $this->assertSame([$this->invoice->id, 'fake', '133200.00', 'pending'], [$charge->invoice_id, $charge->gateway, $charge->amount, $charge->status]);

        $this->nextRequest()->post(route('portal.invoices.pay', $this->invoice->id))->assertRedirect(route('billing.fake-checkout.show', $charge->reference));
        $this->assertSame(1, DB::table('payment_charges')->count());
        $this->assertSame(1, $this->gatewayCalls());

        /** @var FakePaymentGateway $gateway */
        $gateway = app(PaymentGateway::class);
        $request = $gateway->calls('createCharge')[0]->arguments[0];
        $this->assertSame([$this->invoice->invoice_number, '133200.00', 'budi@mail.test'], [$request->invoiceNumber, $request->amount, $request->customerEmail]);
    }

    public function test_an_expired_charge_is_replaced(): void
    {
        $this->asCustomer($this->budiAccount)->post(route('portal.invoices.pay', $this->invoice->id));
        $this->at('2026-12-06 09:00');
        // The fake keeps charges per invoice in memory; a real gateway would issue a new one.
        app()->forgetInstance(PaymentGateway::class);
        app()->forgetScopedInstances();

        $this->asCustomer($this->budiAccount)->post(route('portal.invoices.pay', $this->invoice->id));

        $this->assertSame(['expired', 'pending'], DB::table('payment_charges')->orderBy('id')->pluck('status')->all());
    }

    public function test_gateway_failure_is_explained_and_nothing_is_stored(): void
    {
        app(PaymentGateway::class)->failNext('createCharge', new ConnectionFailedException('gateway down'));

        $this->asCustomer($this->budiAccount)->post(route('portal.invoices.pay', $this->invoice->id))
            ->assertRedirect(route('portal.invoices.show', $this->invoice->id))
            ->assertSessionHasErrors(['portal' => 'Pembayaran belum bisa dibuat. Coba lagi beberapa saat lagi.']);
        $this->assertSame(0, DB::table('payment_charges')->count());
    }

    public function test_paying_through_the_fake_checkout_settles_the_invoice_and_restores_the_service(): void
    {
        $this->isolateBudi();

        $this->asCustomer($this->budiAccount)->get(route('portal.home'))->assertOk()
            ->assertSeeText('Layanan Anda sedang diisolir.')->assertSeeText('Layanan isolir');

        $this->nextRequest()->post(route('portal.invoices.pay', $this->invoice->id));
        $reference = DB::table('payment_charges')->value('reference');

        $this->nextRequest()->get(route('billing.fake-checkout.show', $reference))->assertOk()
            ->assertSeeText('Simulasi payment gateway')->assertSeeText('Tidak ada uang yang berpindah');

        $this->nextRequest()->post(route('billing.fake-checkout.complete', $reference))
            ->assertRedirect(route('portal.invoices.show', $this->invoice->id))
            ->assertSessionHas('status', 'Pembayaran diterima. Tagihan lunas.');

        $this->assertSame('paid', DB::table('invoices')->where('id', $this->invoice->id)->value('status'));
        $this->assertSame([$reference, 'fake', '133200.00'], array_values((array) DB::table('payments')->select('reference_number', 'gateway', 'amount')->where('invoice_id', $this->invoice->id)->sole()));
        $this->assertSame('recorded', DB::table('payment_webhook_logs')->value('result'));
        $this->assertSame('paid', DB::table('payment_charges')->value('status'));
        $this->assertSame('active', DB::table('internet_services')->where('id', $this->service->id)->value('status'));
        $this->assertSame('paid', DB::table('service_isolations')->value('restore_reason'));

        $this->nextRequest()->get(route('portal.home'))->assertOk()->assertSeeText('Layanan aktif')->assertDontSeeText('Layanan Anda sedang diisolir.');
        $this->nextRequest()->get(route('portal.invoices.show', $this->invoice->id))->assertOk()->assertSeeText('Lunas')->assertSeeText('Pembayaran online');

        // A paid charge cannot be paid again.
        $this->nextRequest()->post(route('billing.fake-checkout.complete', $reference))->assertNotFound();
        $this->nextRequest()->post(route('portal.invoices.pay', $this->invoice->id))->assertSessionHasErrors(['portal' => 'Tagihan ini sudah lunas.']);
    }

    public function test_the_receipt_of_an_own_payment_downloads_as_pdf(): void
    {
        $this->asCustomer($this->budiAccount)->post(route('portal.invoices.pay', $this->invoice->id));
        $this->nextRequest()->post(route('billing.fake-checkout.complete', DB::table('payment_charges')->value('reference')));
        $paymentId = DB::table('payments')->value('id');

        $this->nextRequest()->get(route('portal.invoices.index'))->assertOk()->assertSee(route('portal.payments.receipt', $paymentId), false);
        $this->nextRequest()->get(route('portal.payments.receipt', $paymentId))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition');
    }

    public function test_the_fake_checkout_is_closed_in_production(): void
    {
        $this->asCustomer($this->budiAccount)->post(route('portal.invoices.pay', $this->invoice->id));
        $reference = DB::table('payment_charges')->value('reference');
        $this->app['env'] = 'production';

        $this->nextRequest()->get(route('billing.fake-checkout.show', $reference))->assertNotFound();
        $this->nextRequest()->withSession(['_token' => 'uji'])->post(route('billing.fake-checkout.complete', $reference), ['_token' => 'uji'])->assertNotFound();
        $this->assertSame('unpaid', DB::table('invoices')->where('id', $this->invoice->id)->value('status'));
    }
}
