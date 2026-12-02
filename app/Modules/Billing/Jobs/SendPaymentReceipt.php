<?php

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Billing\Services\ReceiptRenderer;
use App\Modules\Billing\Support\Rupiah;
use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Helpdesk\Services\NotificationSender;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * WhatsApp receipt for one payment (decision PAY-H): text with the amounts
 * and a signed link to the PDF, since MessageDriver sends text only. Keyed
 * by payment, so a retry never messages the customer twice.
 */
class SendPaymentReceipt implements ShouldQueue
{
    use Queueable;

    public const TEMPLATE = 'payment_receipt';

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public int $tenantId,
        public int $paymentId,
    ) {}

    public function handle(TenantContext $tenantContext, NotificationSender $sender, CustomerDirectory $customers, ReceiptRenderer $receipts, PaymentService $payments, TenantDirectory $tenants): void
    {
        [$payment, $invoice] = $tenantContext->run($this->tenantId, function (): array {
            $payment = Payment::query()->findOrFail($this->paymentId);

            return [$payment, Invoice::query()->findOrFail($payment->invoice_id)];
        });
        $customer = $tenantContext->run($this->tenantId, fn () => $customers->contact($invoice->customer_id));

        if (blank($customer['phone'] ?? null)) {
            Log::info('Kwitansi WhatsApp tidak dikirim: pelanggan tanpa nomor.', ['tenant_id' => $this->tenantId, 'payment_id' => $this->paymentId]);

            return;
        }

        $outstanding = $tenantContext->run($this->tenantId, fn () => $payments->outstanding($invoice));
        $body = implode("\n", [
            'Kwitansi pembayaran '.($tenants->name($this->tenantId) ?? 'ISP'),
            "Invoice: {$invoice->invoice_number}",
            "Pelanggan: {$customer['name']} ({$customer['code']})",
            'Dibayar: '.Rupiah::format((string) $payment->getRawOriginal('amount')).' pada '.$payment->paid_at->setTimezone(BillingSettings::forTenant($this->tenantId)->timezone)->format('d/m/Y H:i T'),
            Rupiah::isPositive($outstanding) ? 'Sisa tagihan: '.Rupiah::format($outstanding) : 'Status: LUNAS',
            'Struk PDF: '.$tenantContext->run($this->tenantId, fn () => $receipts->customerLink($payment)),
            'Terima kasih.',
        ]);

        $sender->sendWhatsApp($this->tenantId, "payment:{$payment->id}", self::TEMPLATE, $customer['phone'], $body, $invoice->customer_id, $invoice->id);
    }

    public function failed(?Throwable $exception): void
    {
        Log::warning('Kwitansi WhatsApp gagal dikirim.', ['tenant_id' => $this->tenantId, 'payment_id' => $this->paymentId, 'error' => $exception?->getMessage()]);
    }
}
