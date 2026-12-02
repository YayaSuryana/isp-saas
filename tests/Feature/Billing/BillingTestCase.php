<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Models\Setting;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\Feature\Customer\CustomerScreenTestCase;

/**
 * A tenant with a Rp120.000 package taxed 11%, and helpers that move the
 * clock (Carbon::setTestNow) in WIB.
 */
abstract class BillingTestCase extends CustomerScreenTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->package->update(['price' => '120000', 'tax_percentage' => '11']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    /**
     * Sets the clock to a WIB wall time, e.g. "2027-01-01 00:20".
     */
    protected function at(string $wib): CarbonImmutable
    {
        $now = CarbonImmutable::parse($wib, 'Asia/Jakarta')->utc();
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        return $now;
    }

    protected function service(string $installedWib, string $status = 'active', array $attributes = []): InternetService
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id]);

        return InternetService::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'router_id' => $this->router->id,
            'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'status' => $status,
            'installed_at' => CarbonImmutable::parse($installedWib, 'Asia/Jakarta')->utc(), ...$attributes,
        ]);
    }

    protected function setting(string $key, string $value): void
    {
        app(TenantContext::class)->run($this->tenant->id, fn () => Setting::query()->updateOrCreate(
            ['tenant_id' => $this->tenant->id, 'group' => 'billing', 'key' => $key],
            ['value' => $value, 'type' => 'string'],
        ));
    }

    /**
     * @return array{created: int, existing: int, skipped: int}
     */
    protected function generate(): array
    {
        return app(BillingService::class)->generateInvoices($this->tenant->id, now());
    }

    /**
     * @return array{checked: int, changed: int}
     */
    protected function penalties(): array
    {
        return app(BillingService::class)->applyPenalties($this->tenant->id, now());
    }

    /**
     * @return array<string, mixed>
     */
    protected function invoiceOf(InternetService $service, int $year, int $month): array
    {
        $invoice = app(TenantContext::class)->run($this->tenant->id, fn () => Invoice::query()
            ->where('internet_service_id', $service->id)->where('period_year', $year)->where('period_month', $month)->sole());

        return [
            'number' => $invoice->invoice_number,
            'start' => $invoice->period_start->toDateString(),
            'end' => $invoice->period_end->toDateString(),
            'subtotal' => (string) $invoice->getRawOriginal('subtotal'),
            'tax' => (string) $invoice->getRawOriginal('tax'),
            'penalty' => (string) $invoice->getRawOriginal('penalty'),
            'total' => (string) $invoice->getRawOriginal('total'),
            'due' => $invoice->due_date->toDateString(),
            'status' => $invoice->status,
        ];
    }
}
