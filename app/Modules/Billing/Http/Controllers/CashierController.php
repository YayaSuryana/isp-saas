<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Http\Requests\CashierPaymentRequest;
use App\Modules\Billing\Jobs\SendPaymentReceipt;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\PaymentException;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Billing\Support\Rupiah;
use App\Modules\Customer\Services\CustomerDirectory;
use Illuminate\Http\RedirectResponse;

/**
 * "Proses & Cetak Struk" of the cashier modal (billing.cashier, Keuangan
 * only, decision PAY-C).
 */
class CashierController
{
    public function __invoke(CashierPaymentRequest $request, Invoice $invoice, PaymentService $payments, CustomerDirectory $customers): RedirectResponse
    {
        if (! isset($customers->summaries([$invoice->customer_id])[$invoice->customer_id])) {
            abort(404);
        }

        try {
            $result = $payments->recordCashier(
                $invoice->id,
                (string) $request->validated('amount'),
                (int) $request->validated('cash_account_id'),
                (string) $request->validated('reference_number'),
                $request->validated('notes'),
                (int) $request->user()->id,
            );
        } catch (PaymentException $exception) {
            return back()->withInput()->withErrors(['cashier' => $exception->getMessage()]);
        }

        if ($request->boolean('send_receipt')) {
            SendPaymentReceipt::dispatch($invoice->tenant_id, $result->paymentId);
        }

        $message = 'Pembayaran '.Rupiah::format($result->recorded)." untuk {$invoice->invoice_number} tercatat. "
            .($result->invoicePaid ? 'Invoice lunas.' : 'Sisa tagihan '.Rupiah::format($result->outstandingAfter).'.')
            .(Rupiah::isPositive($result->change) ? ' Kembalian '.Rupiah::format($result->change).'.' : '')
            .($request->boolean('send_receipt') ? ' Kwitansi WhatsApp diantrekan.' : '');

        return back()->with('status', $message)->with('receipt_url', route('billing.payments.receipt', $result->paymentId));
    }
}
