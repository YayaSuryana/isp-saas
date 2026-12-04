<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Invoices and payments of one customer for the customer portal (dates in
 * the tenant's billing time zone, Indonesian month names). Every
 * read is limited to that customer: an id of someone else is a
 * ModelNotFoundException (404), never a 403.
 */
class CustomerInvoices
{
    public function __construct(
        private PaymentService $payments,
        private ReceiptRenderer $receipts,
    ) {}

    /**
     * Not cancelled, newest period first.
     *
     * @return list<PortalInvoice>
     */
    public function of(int $customerId): array
    {
        return $this->query($customerId)
            ->where('status', '!=', InvoiceStatus::Cancelled->value)
            ->orderByDesc('period_year')->orderByDesc('period_month')->orderByDesc('id')
            ->get()
            ->map(fn (Invoice $invoice): PortalInvoice => $this->toPortal($invoice))
            ->all();
    }

    /**
     * @throws ModelNotFoundException
     */
    public function find(int $customerId, int $invoiceId): PortalInvoice
    {
        return $this->toPortal($this->query($customerId)->findOrFail($invoiceId));
    }

    /**
     * The unpaid invoice due first, for the home screen.
     */
    public function nearestUnpaid(int $customerId): ?PortalInvoice
    {
        $invoice = $this->query($customerId)->where('status', InvoiceStatus::Unpaid->value)->orderBy('due_date')->orderBy('id')->first();

        return $invoice === null ? null : $this->toPortal($invoice);
    }

    /**
     * Successful payments, newest first; of one invoice when given.
     *
     * @return list<PortalPayment>
     */
    public function payments(int $customerId, ?int $invoiceId = null): array
    {
        $timezone = null;

        return Payment::query()
            ->whereIn('invoice_id', $this->query($customerId)->select('id'))
            ->when($invoiceId !== null, fn ($query) => $query->where('invoice_id', $invoiceId))
            ->where('status', PaymentService::SUCCESS)
            ->with('invoice:id,invoice_number')
            ->orderByDesc('paid_at')->orderByDesc('id')
            ->get()
            ->map(function (Payment $payment) use (&$timezone): PortalPayment {
                $timezone ??= BillingSettings::forTenant($payment->tenant_id)->timezone;

                return new PortalPayment(
                    $payment->id, $payment->invoice_id, $payment->invoice->invoice_number,
                    (string) $payment->getRawOriginal('amount'), self::methodLabel($payment),
                    CarbonImmutable::parse($payment->paid_at)->setTimezone($timezone)->locale('id'),
                );
            })
            ->all();
    }

    /**
     * @return array{content: string, filename: string}
     *
     * @throws ModelNotFoundException
     */
    public function receipt(int $customerId, int $paymentId): array
    {
        $payment = Payment::query()
            ->whereIn('invoice_id', $this->query($customerId)->select('id'))
            ->where('status', PaymentService::SUCCESS)
            ->findOrFail($paymentId);

        return ['content' => $this->receipts->pdf($payment), 'filename' => $this->receipts->filename($payment)];
    }

    /**
     * @return Builder<Invoice>
     */
    private function query(int $customerId)
    {
        return Invoice::query()->where('customer_id', $customerId);
    }

    private function toPortal(Invoice $invoice): PortalInvoice
    {
        $timezone = BillingSettings::forTenant($invoice->tenant_id)->timezone;
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $status = InvoiceStatus::from($invoice->status);
        $dueDate = CarbonImmutable::parse($invoice->due_date->format('Y-m-d'), $timezone)->locale('id');

        return new PortalInvoice(
            $invoice->id,
            $invoice->invoice_number,
            $invoice->internet_service_id,
            CarbonImmutable::parse($invoice->period_start->format('Y-m-d'), $timezone)->locale('id'),
            CarbonImmutable::parse($invoice->period_end->format('Y-m-d'), $timezone)->locale('id'),
            (string) $invoice->getRawOriginal('subtotal'),
            (string) $invoice->getRawOriginal('tax'),
            (string) $invoice->getRawOriginal('discount'),
            (string) $invoice->getRawOriginal('penalty'),
            (string) $invoice->getRawOriginal('total'),
            $status === InvoiceStatus::Unpaid ? $this->payments->outstanding($invoice) : '0.00',
            $status,
            $dueDate,
            $invoice->paid_at === null ? null : CarbonImmutable::parse($invoice->paid_at)->setTimezone($timezone)->locale('id'),
            $status === InvoiceStatus::Unpaid && $dueDate->lt($today),
        );
    }

    private static function methodLabel(Payment $payment): string
    {
        return match (true) {
            $payment->gateway === PaymentService::MANUAL && $payment->payment_method === 'tunai' => 'Tunai di loket',
            $payment->gateway === PaymentService::MANUAL => 'Transfer (dicatat kasir)',
            default => 'Pembayaran online',
        };
    }
}
