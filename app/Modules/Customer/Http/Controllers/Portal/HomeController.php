<?php

namespace App\Modules\Customer\Http\Controllers\Portal;

use App\Modules\Billing\Services\CustomerInvoices;
use App\Modules\Customer\Services\PortalCustomer;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Portal home (customer-beranda.png): package and status of each service,
 * and the unpaid invoice due first.
 */
class HomeController
{
    public function __invoke(PortalCustomer $customer, CustomerInvoices $invoices): View
    {
        return view('customer::portal.home', [
            'services' => $customer->services(),
            'invoice' => $invoices->nearestUnpaid($customer->id()),
            'packageNames' => $customer->packageNames(),
            'firstName' => Str::of($customer->profile()['name'])->trim()->before(' ')->toString(),
        ]);
    }
}
