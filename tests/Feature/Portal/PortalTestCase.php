<?php

namespace Tests\Feature\Portal;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerAccount;
use App\Modules\Customer\Models\InternetService;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Billing\PaymentTestCase;

/**
 * Customer portal (decision PRT-A). Budi has the December invoice of
 * PaymentTestCase (Rp133.200, due 10 Dec) and a portal account. Sari is
 * another customer of the same ISP with her own invoice; Tono is a customer
 * of another ISP with the same customer ID as Budi. Now is 5 Dec 2026.
 */
abstract class PortalTestCase extends PaymentTestCase
{
    protected const PASSWORD = 'rahasia-budi';

    protected Customer $budi;

    protected CustomerAccount $budiAccount;

    protected Customer $sari;

    protected CustomerAccount $sariAccount;

    protected InternetService $sariService;

    protected Invoice $sariInvoice;

    protected Tenant $otherTenant;

    protected Customer $tono;

    protected CustomerAccount $tonoAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->at('2026-12-05 09:00');

        DB::table('customers')->where('id', $this->service->customer_id)->update(['code' => 'CUST-00001', 'email' => 'budi@mail.test']);
        $this->budi = $this->inTenant($this->tenant, fn () => Customer::query()->findOrFail($this->service->customer_id));
        $this->budiAccount = CustomerAccount::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $this->budi->id, 'password' => self::PASSWORD]);

        $this->sariService = $this->service('2026-10-01 08:00');
        DB::table('customers')->where('id', $this->sariService->customer_id)->update(['name' => 'Sari Wulandari', 'code' => 'CUST-00002', 'email' => 'sari@mail.test']);
        $this->sari = $this->inTenant($this->tenant, fn () => Customer::query()->findOrFail($this->sariService->customer_id));
        $this->sariAccount = CustomerAccount::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $this->sari->id, 'password' => 'rahasia-sari']);
        $this->sariInvoice = Invoice::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $this->sari->id, 'internet_service_id' => $this->sariService->id,
            'invoice_number' => 'INV-SARI-1', 'period_month' => 11, 'period_year' => 2026, 'total' => '133200', 'status' => 'unpaid',
        ]);

        $this->otherTenant = $this->makeTenant(['name' => 'ISP Lain']);
        $this->tono = Customer::factory()->create([
            'tenant_id' => $this->otherTenant->id, 'branch_id' => $this->branch([], $this->otherTenant)->id,
            'code' => 'CUST-00001', 'name' => 'Tono', 'email' => 'tono@mail.test',
        ]);
        $this->tonoAccount = CustomerAccount::factory()->create(['tenant_id' => $this->otherTenant->id, 'customer_id' => $this->tono->id, 'password' => 'rahasia-tono']);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    protected function inTenant(Tenant $tenant, callable $callback): mixed
    {
        return app(TenantContext::class)->run($tenant->id, $callback);
    }

    protected function asCustomer(CustomerAccount $account): static
    {
        app(TenantContext::class)->clear();
        app(BranchContext::class)->clear();

        $this->actingAs($account, 'customer');

        return $this->nextRequest();
    }

    /**
     * Every real request starts on the default guard; the test app keeps the
     * guard an earlier request switched to, so reset it between visits.
     */
    protected function nextRequest(): static
    {
        app('auth')->shouldUse('web');

        return $this;
    }
}
