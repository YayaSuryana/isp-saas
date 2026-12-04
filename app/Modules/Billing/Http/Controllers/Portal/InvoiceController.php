<?php

namespace App\Modules\Billing\Http\Controllers\Portal;

use App\Modules\Billing\Services\CustomerInvoices;
use App\Modules\Billing\Services\PortalCheckout;
use App\Modules\Billing\Services\PortalCheckoutException;
use App\Modules\Customer\Services\PortalCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Tagihan & Pembayaran in the customer portal (customer-tagihan.png):
 * invoices, payment history, "Bayar" through the payment gateway, receipts.
 * Everything is limited to the logged-in customer; other ids are 404.
 */
class InvoiceController
{
    public function __construct(
        private PortalCustomer $customer,
        private CustomerInvoices $invoices,
    ) {}

    public function index(): View
    {
        $invoices = collect($this->invoices->of($this->customer->id()));

        return view('billing::portal.index', [
            'unpaid' => $invoices->filter->isPayable()->values(),
            'others' => $invoices->reject->isPayable()->values(),
            'payments' => $this->invoices->payments($this->customer->id()),
            'packageNames' => $this->customer->packageNames(),
        ]);
    }

    public function show(int $invoice): View
    {
        $portalInvoice = $this->invoices->find($this->customer->id(), $invoice);

        return view('billing::portal.show', [
            'invoice' => $portalInvoice,
            'payments' => $this->invoices->payments($this->customer->id(), $portalInvoice->id),
            'packageName' => $this->customer->packageNames()[$portalInvoice->serviceId] ?? null,
        ]);
    }

    public function pay(int $invoice, PortalCheckout $checkout): RedirectResponse
    {
        try {
            return redirect()->away($checkout->start($this->customer->id(), $invoice));
        } catch (PortalCheckoutException $exception) {
            return redirect()->route('portal.invoices.show', $invoice)->withErrors(['portal' => $exception->getMessage()]);
        }
    }

    public function receipt(int $payment): Response
    {
        $receipt = $this->invoices->receipt($this->customer->id(), $payment);

        return response($receipt['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$receipt['filename'].'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
