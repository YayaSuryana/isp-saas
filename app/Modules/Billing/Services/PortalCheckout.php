<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Integrations\ChargeRequest;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\PaymentCharge;
use App\Modules\Billing\Support\Rupiah;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Shared\Integrations\IntegrationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * "Bayar" in the customer portal (decision PRT-E): one live charge per
 * invoice at the payment gateway, for what is still owed. A pending charge
 * that has not expired and has the same amount is reused; any other
 * pending charge is marked expired. The invoice becomes paid only through
 * the gateway webhook (PaymentWebhookController), never here.
 */
class PortalCheckout
{
    public const VALID_HOURS = 24;

    /**
     * A charge this close to expiry is not handed out again.
     */
    private const REUSE_MARGIN_MINUTES = 10;

    public function __construct(
        private PaymentGateway $gateway,
        private PaymentService $payments,
        private CustomerDirectory $customers,
    ) {}

    /**
     * Where to send the customer to pay.
     *
     * @throws ModelNotFoundException when the invoice is not the customer's
     * @throws PortalCheckoutException
     */
    public function start(int $customerId, int $invoiceId): string
    {
        $charge = DB::transaction(function () use ($customerId, $invoiceId): PaymentCharge {
            $invoice = Invoice::query()->where('customer_id', $customerId)->findOrFail($invoiceId);
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ["payment-charge:{$invoice->id}"]);

            $owed = $invoice->status === InvoiceStatus::Unpaid->value ? $this->payments->outstanding($invoice) : '0.00';

            if (! Rupiah::isPositive($owed)) {
                throw new PortalCheckoutException('Tagihan ini sudah lunas.');
            }

            $pending = PaymentCharge::query()->where('invoice_id', $invoice->id)->where('status', PaymentCharge::PENDING)->get();
            $reusable = $pending->first(fn (PaymentCharge $charge): bool => $charge->gateway === $this->gateway->name()
                && bccomp((string) $charge->getRawOriginal('amount'), $owed, 2) === 0
                && $charge->expires_at->gt(now()->addMinutes(self::REUSE_MARGIN_MINUTES)));

            if ($reusable !== null) {
                return $reusable;
            }

            PaymentCharge::query()->whereKey($pending->modelKeys())->update(['status' => PaymentCharge::EXPIRED]);

            return $this->create($invoice, $owed);
        });

        return self::fakeCheckoutEnabled() && $charge->gateway === 'fake'
            ? route('billing.fake-checkout.show', $charge->reference)
            : $charge->payment_url;
    }

    /**
     * Marks the charge behind a recorded gateway payment as paid.
     */
    public function markPaid(string $gateway, string $reference): void
    {
        PaymentCharge::query()->where('gateway', $gateway)->where('reference', $reference)->update(['status' => PaymentCharge::PAID]);
    }

    /**
     * The simulated checkout page of the Fake gateway: only with the fake
     * driver and never in production.
     */
    public static function fakeCheckoutEnabled(): bool
    {
        return config('integrations.payment.driver') === 'fake' && ! app()->isProduction();
    }

    private function create(Invoice $invoice, string $owed): PaymentCharge
    {
        $contact = $this->customers->contact($invoice->customer_id);

        try {
            $charge = $this->gateway->createCharge(new ChargeRequest(
                $invoice->invoice_number,
                $owed,
                $contact['name'] ?? 'Pelanggan',
                now()->addHours(self::VALID_HOURS)->toDateTimeImmutable(),
                $contact['email'] ?? null,
                $contact['phone'] ?? null,
            ));
        } catch (IntegrationException $exception) {
            report($exception);

            throw new PortalCheckoutException('Pembayaran belum bisa dibuat. Coba lagi beberapa saat lagi.', previous: $exception);
        }

        return PaymentCharge::query()->create([
            'invoice_id' => $invoice->id,
            'gateway' => $charge->gateway,
            'reference' => $charge->reference,
            'amount' => $charge->amount,
            'payment_url' => $charge->paymentUrl,
            'status' => PaymentCharge::PENDING,
            'expires_at' => $charge->expiresAt,
        ]);
    }
}
