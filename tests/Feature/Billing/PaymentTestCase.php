<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Integrations\FakePaymentGateway;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Billing\Models\CashAccount;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Customer\Models\InternetService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * One December 2026 invoice of Rp133.200 (Rp120.000 + PPN 11%), due on
 * 10 December, created by the billing job; a default cash account.
 */
abstract class PaymentTestCase extends BillingTestCase
{
    protected InternetService $service;

    protected Invoice $invoice;

    protected CashAccount $cash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->service('2026-10-01 08:00');
        DB::table('customers')->where('id', $this->service->customer_id)->update(['name' => 'Budi Santoso', 'phone' => '0812-3456-7890']);
        $this->at('2026-12-01 00:20');
        $this->generate();
        $this->invoice = app(TenantContext::class)->run($this->tenant->id, fn () => Invoice::query()->sole());
        $this->cash = CashAccount::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'name' => 'Kas Tunai Loket', 'is_default' => true, 'balance' => 500000]);
    }

    protected function gateway(): FakePaymentGateway
    {
        return app(PaymentGateway::class);
    }

    protected function invoiceRow(): object
    {
        return DB::table('invoices')->where('id', $this->invoice->id)->first();
    }
}
