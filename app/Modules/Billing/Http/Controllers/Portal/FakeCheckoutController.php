<?php

namespace App\Modules\Billing\Http\Controllers\Portal;

use App\Modules\Billing\Http\Controllers\PaymentWebhookController;
use App\Modules\Billing\Integrations\FakePaymentGateway;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Billing\Integrations\PaymentStatus;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\PaymentCharge;
use App\Modules\Billing\Services\PortalCheckout;
use App\Modules\Customer\Services\PortalCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Stand-in for the gateway's payment page while the Fake driver is used
 * (development and demo only, decision PRT-E). "Bayar" signs a webhook the
 * way the gateway would and hands it to the real webhook controller, so the
 * invoice is settled by the same path as in production.
 */
class FakeCheckoutController
{
    public function show(string $reference, PortalCustomer $customer): View
    {
        [$charge, $invoice] = $this->chargeOf($reference, $customer->id());

        return view('billing::portal.fake-checkout', ['charge' => $charge, 'invoice' => $invoice]);
    }

    public function complete(string $reference, PortalCustomer $customer): RedirectResponse
    {
        [$charge, $invoice] = $this->chargeOf($reference, $customer->id());

        /** @var FakePaymentGateway $gateway */
        $gateway = app(PaymentGateway::class);
        $webhook = $gateway->signedWebhook([
            'reference' => $charge->reference,
            'invoice_number' => $invoice->invoice_number,
            'status' => PaymentStatus::Paid->value,
            'amount' => (string) $charge->getRawOriginal('amount'),
            'paid_at' => now()->toAtomString(),
        ]);

        $server = collect($webhook['headers'])->mapWithKeys(fn (string $value, string $name): array => ['HTTP_'.strtoupper(str_replace('-', '_', $name)) => $value])->all();
        $notification = Request::create(route('billing.webhooks.payment', ['gateway' => $charge->gateway, 'tenant' => $charge->tenant_id]), 'POST', server: [...$server, 'CONTENT_TYPE' => 'application/json'], content: $webhook['payload']);
        $response = app()->call([app(PaymentWebhookController::class), '__invoke'], ['request' => $notification, 'gateway' => $charge->gateway, 'tenant' => $charge->tenant_id]);

        return $response->isSuccessful()
            ? redirect()->route('portal.invoices.show', $invoice->id)->with('status', 'Pembayaran diterima. Tagihan lunas.')
            : redirect()->route('portal.invoices.show', $invoice->id)->withErrors(['portal' => 'Simulasi pembayaran ditolak: '.($response->getData(true)['message'] ?? 'galat tidak dikenal')]);
    }

    /**
     * @return array{PaymentCharge, Invoice}
     */
    private function chargeOf(string $reference, int $customerId): array
    {
        abort_unless(PortalCheckout::fakeCheckoutEnabled() && app(PaymentGateway::class) instanceof FakePaymentGateway, 404);

        $charge = PaymentCharge::query()->where('gateway', 'fake')->where('reference', $reference)->where('status', PaymentCharge::PENDING)->firstOrFail();
        $invoice = Invoice::query()->where('customer_id', $customerId)->findOrFail($charge->invoice_id);

        return [$charge, $invoice];
    }
}
