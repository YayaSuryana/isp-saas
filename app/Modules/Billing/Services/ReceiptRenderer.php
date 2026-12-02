<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Support\Rupiah;
use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Core\Services\UserDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\URL;

/**
 * Payment receipt (struk/kwitansi) as PDF, and the signed link a customer
 * opens from the WhatsApp receipt (decision PAY-H: valid 30 days). Runs in
 * the payment's tenant.
 */
class ReceiptRenderer
{
    public const LINK_DAYS = 30;

    public function __construct(
        private CustomerDirectory $customers,
        private TenantDirectory $tenants,
        private PaymentService $payments,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(Payment $payment): array
    {
        $invoice = Invoice::query()->findOrFail($payment->invoice_id);
        $packageId = $this->customers->servicePackages([$invoice->internet_service_id])[$invoice->internet_service_id] ?? null;
        $kasir = $payment->gateway_response['kasir'] ?? null;

        return [
            'tenantName' => $this->tenants->name($payment->tenant_id) ?? 'ISP',
            'payment' => $payment,
            'invoice' => $invoice,
            'customer' => $this->customers->contact($invoice->customer_id) ?? ['name' => '–', 'code' => '–', 'phone' => null],
            'packageName' => $packageId ? BillingPackage::withTrashed()->find($packageId)?->name : null,
            'operator' => $payment->received_by ? (app(UserDirectory::class)->profiles([$payment->received_by])[$payment->received_by]['name'] ?? null) : null,
            'paidAt' => $payment->paid_at?->copy()->setTimezone(BillingSettings::forTenant($payment->tenant_id)->timezone)->format('d/m/Y H:i T'),
            'amount' => Rupiah::format((string) $payment->getRawOriginal('amount')),
            'tendered' => $kasir ? Rupiah::format($kasir['tendered']) : null,
            'change' => $kasir && Rupiah::isPositive($kasir['change']) ? Rupiah::format($kasir['change']) : null,
            'invoiceTotal' => Rupiah::format((string) $invoice->getRawOriginal('total')),
            'outstanding' => Rupiah::format($this->payments->outstanding($invoice)),
            'paid' => $invoice->status === InvoiceStatus::Paid->value,
        ];
    }

    public function pdf(Payment $payment): string
    {
        return Pdf::loadView('billing::receipts.pdf', $this->data($payment))->setPaper('a5')->output();
    }

    public function filename(Payment $payment): string
    {
        return 'struk-'.preg_replace('/[^A-Za-z0-9-]+/', '-', $payment->reference_number).'.pdf';
    }

    public function customerLink(Payment $payment): string
    {
        return URL::temporarySignedRoute('billing.receipts.public', now()->addDays(self::LINK_DAYS), ['tenant' => $payment->tenant_id, 'payment' => $payment->id]);
    }
}
