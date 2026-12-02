<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\ReceiptRenderer;
use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\Response;

/**
 * Payment receipt PDF: for staff (billing.view, own branch), and for the
 * customer through the signed link in the WhatsApp receipt.
 */
class ReceiptController
{
    public function staff(Payment $payment, ReceiptRenderer $receipts, CustomerDirectory $customers): Response
    {
        $customerId = Invoice::query()->whereKey($payment->invoice_id)->value('customer_id');
        if ($customerId === null || ! isset($customers->summaries([(int) $customerId])[(int) $customerId])) {
            abort(404);
        }

        return $this->pdf($payment, $receipts);
    }

    public function customer(int $tenant, int $payment, ReceiptRenderer $receipts, TenantContext $tenantContext, TenantDirectory $tenants): Response
    {
        abort_unless($tenants->exists($tenant), 404);

        return $tenantContext->run($tenant, fn () => $this->pdf(Payment::query()->findOrFail($payment), $receipts));
    }

    private function pdf(Payment $payment, ReceiptRenderer $receipts): Response
    {
        return response($receipts->pdf($payment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$receipts->filename($payment).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
