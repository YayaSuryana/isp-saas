<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Integrations\Charge;
use App\Modules\Billing\Integrations\ChargeRequest;
use App\Modules\Billing\Integrations\PaymentStatus;
use App\Modules\Billing\Services\InvoicePaid;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;

/**
 * POST /api/billing/webhooks/{gateway}/{tenant} with the fake gateway:
 * signature, idempotency on the reference, partial and excess payments,
 * the raw log without card data, and InvoicePaid once.
 */
class PaymentWebhookTest extends PaymentTestCase
{
    private function charge(string $amount = '133200.00'): Charge
    {
        return $this->gateway()->createCharge(new ChargeRequest($this->invoice->invoice_number, $amount, 'Budi Santoso', new \DateTimeImmutable('+1 day')));
    }

    /**
     * @param  array{payload: string, headers: array<string, string>}  $webhook
     */
    private function deliver(array $webhook, ?int $tenantId = null, string $gateway = 'fake'): TestResponse
    {
        $server = collect($webhook['headers'])->mapWithKeys(fn ($value, $name) => ['HTTP_'.strtoupper(str_replace('-', '_', $name)) => $value])->all();

        return $this->call('POST', route('billing.webhooks.payment', ['gateway' => $gateway, 'tenant' => $tenantId ?? $this->tenant->id]), [], [], [], [...$server, 'CONTENT_TYPE' => 'application/json'], $webhook['payload']);
    }

    public function test_the_same_webhook_twice_records_one_payment_and_one_invoice_paid(): void
    {
        Event::fake([InvoicePaid::class]);
        $webhook = $this->gateway()->webhookFor($this->charge(), PaymentStatus::Paid);

        $this->deliver($webhook)->assertOk()->assertJson(['message' => 'Pembayaran dicatat.']);
        $this->deliver($webhook)->assertOk()->assertJson(['message' => 'Pembayaran ini sudah tercatat.']);

        $this->assertSame(1, DB::table('payments')->count());
        $payment = DB::table('payments')->first();
        $this->assertSame(['fake', '133200.00', 'success', null], [$payment->gateway, $payment->amount, $payment->status, $payment->received_by]);
        $this->assertMatchesRegularExpression('/^FAKE-000001-[0-9A-F]{6}$/', $payment->reference_number);
        $this->assertSame('paid', $this->invoiceRow()->status);
        $this->assertNotNull($this->invoiceRow()->paid_at);
        $this->assertSame(0, DB::table('cash_transactions')->count(), 'Uang gateway masuk rekening settlement, bukan kas loket.');
        Event::assertDispatchedTimes(InvoicePaid::class, 1);
        Event::assertDispatched(InvoicePaid::class, fn (InvoicePaid $event) => $event->invoiceId === $this->invoice->id && $event->tenantId === $this->tenant->id);
        $this->assertSame(['recorded', 'duplicate'], DB::table('payment_webhook_logs')->orderBy('id')->pluck('result')->all());
    }

    public function test_a_wrong_signature_is_401_and_nothing_is_recorded(): void
    {
        $webhook = $this->gateway()->webhookFor($this->charge(), PaymentStatus::Paid);
        $webhook['headers']['X-Fake-Signature'] = str_repeat('0', 64);

        $this->deliver($webhook)->assertUnauthorized();
        unset($webhook['headers']['X-Fake-Signature']);
        $this->deliver($webhook)->assertUnauthorized();

        $this->assertSame(0, DB::table('payments')->count());
        $this->assertSame('unpaid', $this->invoiceRow()->status);
        $logs = DB::table('payment_webhook_logs')->get();
        $this->assertSame([false, false], $logs->pluck('signature_valid')->all());
        $this->assertSame([401, 401], $logs->pluck('http_status')->map(fn ($status) => (int) $status)->all());
        $this->assertSame('rejected', $logs->first()->result);
    }

    public function test_not_paid_statuses_and_unknown_targets(): void
    {
        $charge = $this->charge();
        $this->deliver($this->gateway()->webhookFor($charge, PaymentStatus::Pending))->assertOk();
        $this->deliver($this->gateway()->webhookFor($charge, PaymentStatus::Expired))->assertOk();
        $this->assertSame(['ignored', 'ignored'], DB::table('payment_webhook_logs')->pluck('result')->all());

        $this->deliver($this->gateway()->signedWebhook(['reference' => 'FAKE-9', 'invoice_number' => 'INV-209901-00001', 'status' => 'paid', 'amount' => '1000.00']))
            ->assertUnprocessable()->assertJson(['message' => 'Invoice tidak ditemukan.']);
        $this->deliver($this->gateway()->signedWebhook(['reference' => 'FAKE-9']))->assertUnprocessable();

        $this->deliver($this->gateway()->webhookFor($charge, PaymentStatus::Paid), 999999)->assertNotFound();
        $this->deliver($this->gateway()->webhookFor($charge, PaymentStatus::Paid), gateway: 'midtrans')->assertNotFound();
        $this->assertSame(0, DB::table('payments')->count());
    }

    public function test_partial_payments_settle_the_invoice_when_covered(): void
    {
        Event::fake([InvoicePaid::class]);

        $this->deliver($this->gateway()->signedWebhook(['reference' => 'FAKE-A', 'invoice_number' => $this->invoice->invoice_number, 'status' => 'paid', 'amount' => '100000.00']))->assertOk();
        $this->assertSame('unpaid', $this->invoiceRow()->status);
        Event::assertNotDispatched(InvoicePaid::class);

        $this->deliver($this->gateway()->signedWebhook(['reference' => 'FAKE-B', 'invoice_number' => $this->invoice->invoice_number, 'status' => 'paid', 'amount' => '33200.00']))->assertOk();
        $this->assertSame('paid', $this->invoiceRow()->status);
        Event::assertDispatchedTimes(InvoicePaid::class, 1);
    }

    public function test_an_excess_is_recorded_and_flagged(): void
    {
        $this->deliver($this->gateway()->signedWebhook(['reference' => 'FAKE-X', 'invoice_number' => $this->invoice->invoice_number, 'status' => 'paid', 'amount' => '150000.00']))->assertOk();

        $payment = DB::table('payments')->sole();
        $this->assertSame('150000.00', $payment->amount);
        $this->assertSame('Kelebihan bayar Rp16.800 dari payment gateway; tangani manual (refund atau tagihan berikutnya).', $payment->notes);
        $this->assertSame('paid', $this->invoiceRow()->status);
    }

    public function test_card_data_never_reaches_the_database(): void
    {
        $webhook = $this->gateway()->signedWebhook([
            'reference' => 'FAKE-C', 'invoice_number' => $this->invoice->invoice_number, 'status' => 'paid', 'amount' => '133200.00',
            'masked_card' => '481111-1114', 'card_type' => 'credit',
            'payment' => ['card_number' => '4811111111111114', 'cvv' => '123', 'bank' => 'bni', 'note' => 'kartu 4811111111111114'],
        ]);
        $webhook['headers']['Authorization'] = 'Basic rahasia';

        $this->deliver($webhook)->assertOk();

        $stored = DB::table('payment_webhook_logs')->value('payload').DB::table('payments')->value('gateway_response').DB::table('payment_webhook_logs')->value('headers');
        foreach (['481111', '4811111111111114', '"cvv"', 'card_type', 'masked_card', 'Basic rahasia'] as $secret) {
            $this->assertStringNotContainsString($secret, $stored);
        }
        $this->assertStringContainsString('"bank":"bni"', DB::table('payment_webhook_logs')->value('payload'));
        $this->assertStringContainsString('kartu [disamarkan]', DB::table('payment_webhook_logs')->value('payload'));
    }

    public function test_the_webhook_log_is_append_only(): void
    {
        $this->deliver($this->gateway()->webhookFor($this->charge(), PaymentStatus::Paid))->assertOk();

        $this->expectException(QueryException::class);
        DB::table('payment_webhook_logs')->update(['result' => 'error']);
    }
}
