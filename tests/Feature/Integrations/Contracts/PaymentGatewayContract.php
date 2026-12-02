<?php

namespace Tests\Feature\Integrations\Contracts;

use App\Modules\Billing\Integrations\Charge;
use App\Modules\Billing\Integrations\ChargeRequest;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Billing\Integrations\PaymentStatus;
use App\Shared\Integrations\RejectedException;
use DateTimeImmutable;
use Tests\TestCase;

/**
 * Behaviour every PaymentGateway must have (docs/integrasi.md).
 */
abstract class PaymentGatewayContract extends TestCase
{
    abstract protected function gateway(): PaymentGateway;

    /**
     * A webhook as the gateway would send it for $charge (sandbox
     * notification for a real driver).
     *
     * @return array{payload: string, headers: array<string, string>}
     */
    abstract protected function signedWebhook(Charge $charge, PaymentStatus $status): array;

    private function request(string $invoiceNumber = 'INV-CONTRACT-0001', string $amount = '166500.00'): ChargeRequest
    {
        return new ChargeRequest($invoiceNumber, $amount, 'Pelanggan Kontrak', new DateTimeImmutable('+1 day'), 'kontrak@mail.test', '081200000001');
    }

    public function test_create_charge_returns_reference_and_payment_url(): void
    {
        $charge = $this->gateway()->createCharge($this->request());

        $this->assertSame($this->gateway()->name(), $charge->gateway);
        $this->assertNotSame('', $charge->reference);
        $this->assertSame('INV-CONTRACT-0001', $charge->invoiceNumber);
        $this->assertSame('166500.00', $charge->amount);
        $this->assertStringStartsWith('https://', $charge->paymentUrl);
    }

    public function test_create_charge_is_idempotent_per_invoice(): void
    {
        $first = $this->gateway()->createCharge($this->request());
        $again = $this->gateway()->createCharge($this->request());
        $other = $this->gateway()->createCharge($this->request('INV-CONTRACT-0002'));

        $this->assertSame($first->reference, $again->reference);
        $this->assertNotSame($first->reference, $other->reference);
    }

    public function test_signed_webhook_is_verified_and_parsed(): void
    {
        $charge = $this->gateway()->createCharge($this->request());
        ['payload' => $payload, 'headers' => $headers] = $this->signedWebhook($charge, PaymentStatus::Paid);

        $this->assertTrue($this->gateway()->verifyWebhookSignature($payload, $headers));

        $notification = $this->gateway()->parseWebhook($payload, $headers);

        $this->assertSame($this->gateway()->name(), $notification->gateway);
        $this->assertSame($charge->reference, $notification->reference);
        $this->assertSame($charge->invoiceNumber, $notification->invoiceNumber);
        $this->assertSame(PaymentStatus::Paid, $notification->status);
        $this->assertSame('166500.00', $notification->amount);
        $this->assertNotNull($notification->paidAt);
    }

    public function test_header_names_are_case_insensitive(): void
    {
        $charge = $this->gateway()->createCharge($this->request());
        ['payload' => $payload, 'headers' => $headers] = $this->signedWebhook($charge, PaymentStatus::Paid);

        $lowercased = array_change_key_case($headers, CASE_LOWER);

        $this->assertTrue($this->gateway()->verifyWebhookSignature($payload, $lowercased));
    }

    public function test_tampered_webhook_is_refused(): void
    {
        $charge = $this->gateway()->createCharge($this->request());
        ['payload' => $payload, 'headers' => $headers] = $this->signedWebhook($charge, PaymentStatus::Paid);
        $tampered = str_replace('166500.00', '1.00', $payload);

        $this->assertNotSame($payload, $tampered);
        $this->assertFalse($this->gateway()->verifyWebhookSignature($tampered, $headers));
        $this->assertFalse($this->gateway()->verifyWebhookSignature($payload, []));

        $this->expectException(RejectedException::class);
        $this->gateway()->parseWebhook($tampered, $headers);
    }
}
