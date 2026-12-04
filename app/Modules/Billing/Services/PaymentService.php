<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Integrations\PaymentNotification;
use App\Modules\Billing\Models\CashAccount;
use App\Modules\Billing\Models\CashTransaction;
use App\Modules\Billing\Models\FinanceCategory;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Records payments and settles invoices (decisions PAY-A to PAY-J). Runs in
 * the active tenant.
 *
 * - One transaction: the invoice row is locked, the payment stored, the
 *   invoice marked paid when its payments reach the total, and for the
 *   cashier the cash transaction and account balance written.
 * - Partial payments are allowed; the invoice stays unpaid until covered.
 * - Cashier: the amount handed over may exceed what is owed; only what is
 *   owed is recorded, the rest is change.
 * - Gateway: the amount received is recorded in full; anything above what
 *   was owed is flagged for manual handling (no customer credit balance).
 * - InvoicePaid is dispatched after commit, once, when the status moves
 *   from unpaid to paid.
 */
class PaymentService
{
    public const SUCCESS = 'success';

    public const MANUAL = 'manual';

    public const CATEGORY = 'Pembayaran Tagihan';

    /**
     * What is still owed: total minus successful payments.
     */
    public function outstanding(Invoice $invoice): string
    {
        $paid = (string) (Payment::query()->where('invoice_id', $invoice->id)->where('status', self::SUCCESS)->sum('amount') ?: '0');
        $left = Rupiah::subtract(Rupiah::of((string) $invoice->getRawOriginal('total')), Rupiah::of($paid));

        return bccomp($left, '0', 2) < 0 ? '0.00' : $left;
    }

    /**
     * @throws PaymentException
     */
    public function recordCashier(int $invoiceId, string $tendered, int $cashAccountId, string $reference, ?string $notes, int $operatorId): PaymentResult
    {
        $tendered = Rupiah::of($tendered);

        return $this->transaction(function () use ($invoiceId, $tendered, $cashAccountId, $reference, $notes, $operatorId): PaymentResult {
            $invoice = $this->lockInvoice(Invoice::query()->whereKey($invoiceId));

            if ($invoice->status !== InvoiceStatus::Unpaid->value) {
                throw new PaymentException("Invoice {$invoice->invoice_number} tidak bisa dibayar: statusnya {$invoice->status}.");
            }

            $account = CashAccount::query()->where('is_active', true)->lockForUpdate()->find($cashAccountId)
                ?? throw new PaymentException('Akun kas tidak ditemukan atau tidak aktif.');

            $owed = $this->outstanding($invoice);
            $recorded = Rupiah::min($tendered, $owed);
            $change = Rupiah::subtract($tendered, $recorded);

            $payment = Payment::query()->create([
                'invoice_id' => $invoice->id,
                'cash_account_id' => $account->id,
                'received_by' => $operatorId,
                'amount' => $recorded,
                'payment_method' => blank($account->bank_name) ? 'tunai' : 'transfer',
                'gateway' => self::MANUAL,
                'reference_number' => $reference,
                'status' => self::SUCCESS,
                'paid_at' => now(),
                'gateway_response' => ['kasir' => ['tendered' => $tendered, 'change' => $change]],
                'notes' => $notes,
            ]);

            $category = FinanceCategory::query()->firstOrCreate(
                ['name' => self::CATEGORY, 'type' => 'income'],
                ['is_system' => true],
            );
            CashTransaction::query()->create([
                'cash_account_id' => $account->id,
                'finance_category_id' => $category->id,
                'type' => 'income',
                'amount' => $recorded,
                'description' => "Pembayaran {$invoice->invoice_number}",
                'reference_type' => 'payments',
                'reference_id' => $payment->id,
                'created_by' => $operatorId,
            ]);
            $account->update(['balance' => Rupiah::add(Rupiah::of((string) $account->getRawOriginal('balance')), $recorded)]);

            $owedAfter = Rupiah::subtract($owed, $recorded);

            return new PaymentResult($payment->id, $recorded, $owedAfter, $this->settleIfCovered($invoice, $owedAfter, $payment->id), change: $change);
        });
    }

    /**
     * A paid notification from a gateway. Idempotent on (gateway, reference).
     *
     * @param  array<mixed>  $gatewayResponse  already without card data
     *
     * @throws PaymentException when the invoice number is unknown
     */
    public function recordGateway(PaymentNotification $notification, array $gatewayResponse): PaymentResult
    {
        try {
            return $this->transaction(function () use ($notification, $gatewayResponse): PaymentResult {
                $existing = $this->existingGatewayPayment($notification);
                if ($existing !== null) {
                    return $existing;
                }

                $invoice = $this->lockInvoice(Invoice::query()->where('invoice_number', $notification->invoiceNumber));
                $owed = $invoice->status === InvoiceStatus::Unpaid->value ? $this->outstanding($invoice) : '0.00';
                $amount = Rupiah::of($notification->amount);
                $excess = bccomp($amount, $owed, 2) > 0 ? Rupiah::subtract($amount, $owed) : '0.00';

                $payment = Payment::query()->create([
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'payment_method' => $notification->gateway,
                    'gateway' => $notification->gateway,
                    'reference_number' => $notification->reference,
                    'status' => self::SUCCESS,
                    'paid_at' => $notification->paidAt ?? now(),
                    'gateway_response' => $gatewayResponse,
                    'notes' => Rupiah::isPositive($excess) ? 'Kelebihan bayar '.Rupiah::format($excess).' dari payment gateway; tangani manual (refund atau tagihan berikutnya).' : null,
                ]);

                if (Rupiah::isPositive($excess)) {
                    Log::warning('Kelebihan bayar dari payment gateway.', ['invoice_id' => $invoice->id, 'payment_id' => $payment->id, 'excess' => $excess, 'invoice_status' => $invoice->status]);
                }

                $owedAfter = bccomp($amount, $owed, 2) >= 0 ? '0.00' : Rupiah::subtract($owed, $amount);
                app(PortalCheckout::class)->markPaid($notification->gateway, $notification->reference);
                $settled = $invoice->status === InvoiceStatus::Unpaid->value && $this->settleIfCovered($invoice, $owedAfter, $payment->id);

                return new PaymentResult($payment->id, $amount, $owedAfter, $settled, excess: $excess);
            });
        } catch (UniqueConstraintViolationException) {
            return $this->existingGatewayPayment($notification) ?? throw new PaymentException('Pembayaran ganda tidak bisa dicatat.');
        }
    }

    private function existingGatewayPayment(PaymentNotification $notification): ?PaymentResult
    {
        $payment = Payment::query()->where('gateway', $notification->gateway)->where('reference_number', $notification->reference)->first();

        return $payment === null ? null : new PaymentResult($payment->id, Rupiah::of((string) $payment->getRawOriginal('amount')), '0.00', false, duplicate: true);
    }

    /**
     * @param  Builder<Invoice>  $query
     */
    private function lockInvoice($query): Invoice
    {
        return $query->lockForUpdate()->first() ?? throw new PaymentException('Invoice tidak ditemukan.');
    }

    private function settleIfCovered(Invoice $invoice, string $owedAfter, int $paymentId): bool
    {
        if (Rupiah::isPositive($owedAfter)) {
            return false;
        }

        $invoice->update(['status' => InvoiceStatus::Paid->value, 'paid_at' => now()]);
        $event = new InvoicePaid($invoice->tenant_id, $invoice->id, $invoice->customer_id, $invoice->internet_service_id, $paymentId);
        DB::afterCommit(fn () => event($event));

        return true;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}
