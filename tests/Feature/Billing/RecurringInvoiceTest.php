<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\InternetService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Recurring invoices with the clock moved (Carbon::setTestNow): full month,
 * prorate, tax, month and year change, time zone, numbering, idempotency.
 * Package: Rp120.000, tax 11%.
 */
class RecurringInvoiceTest extends BillingTestCase
{
    public function test_full_month_invoice_with_tax_and_due_date(): void
    {
        $service = $this->service('2026-11-15 09:00');
        $this->at('2027-01-01 00:20');

        $this->assertSame(['created' => 1, 'existing' => 0, 'skipped' => 0], $this->generate());
        $this->assertSame([
            'number' => 'INV-202701-00001', 'start' => '2027-01-01', 'end' => '2027-01-31',
            'subtotal' => '120000.00', 'tax' => '13200.00', 'penalty' => '0.00', 'total' => '133200.00',
            'due' => '2027-01-10', 'status' => 'unpaid',
        ], $this->invoiceOf($service, 2027, 1));
    }

    public function test_activation_mid_month_is_prorated_and_due_a_week_after_issue(): void
    {
        $service = $this->service('2027-01-20 10:00');
        $this->at('2027-01-21 00:20');

        $this->generate();

        $invoice = $this->invoiceOf($service, 2027, 1);
        $this->assertSame(['2027-01-20', '2027-01-31'], [$invoice['start'], $invoice['end']], '12 hari: tanggal aktivasi ikut ditagih.');
        $this->assertSame('46452.00', $invoice['subtotal'], '120.000 × 12 ÷ 31 = 46.451,61, dibulatkan ke atas.');
        $this->assertSame('5109.00', $invoice['tax'], '11% dari 46.452 = 5.109,72, dibulatkan ke bawah.');
        $this->assertSame('51561.00', $invoice['total']);
        $this->assertSame('2027-01-28', $invoice['due'], 'Tanggal 10 sudah lewat: 7 hari setelah terbit.');
    }

    public function test_month_change_bills_the_last_day_and_the_new_month(): void
    {
        $service = $this->service('2027-01-31 15:00');
        $this->at('2027-02-01 00:20');

        $this->assertSame(2, $this->generate()['created']);

        $january = $this->invoiceOf($service, 2027, 1);
        $this->assertSame(['INV-202701-00001', '2027-01-31', '3871.00', '425.00', '4296.00', '2027-02-08'], [$january['number'], $january['start'], $january['subtotal'], $january['tax'], $january['total'], $january['due']]);
        $february = $this->invoiceOf($service, 2027, 2);
        $this->assertSame(['INV-202702-00001', '2027-02-01', '2027-02-28', '120000.00', '2027-02-10'], [$february['number'], $february['start'], $february['end'], $february['subtotal'], $february['due']]);

        $this->at('2027-03-01 00:20');
        $this->assertSame(['created' => 1, 'existing' => 0, 'skipped' => 0], $this->generate(), 'Januari tidak ditagih ulang di bulan Maret.');
    }

    public function test_year_change_and_leap_february(): void
    {
        $old = $this->service('2027-06-01 08:00');
        $this->at('2027-12-31 23:00');
        $this->generate();
        $this->at('2028-01-01 00:20');
        $this->generate();

        $this->assertSame(['INV-202801-00001', '2028-01-01', '2028-01-31'], array_values(array_slice($this->invoiceOf($old, 2028, 1), 0, 3)));
        $this->assertSame('INV-202712-00001', $this->invoiceOf($old, 2027, 12)['number']);

        $leap = $this->service('2028-02-15 08:00');
        $this->at('2028-02-16 00:20');
        $this->generate();
        $this->assertSame(['2028-02-15', '2028-02-29', '62069.00'], [$this->invoiceOf($leap, 2028, 2)['start'], $this->invoiceOf($leap, 2028, 2)['end'], $this->invoiceOf($leap, 2028, 2)['subtotal']], '120.000 × 15 ÷ 29 = 62.068,97.');
    }

    public function test_dates_follow_the_tenant_time_zone(): void
    {
        $service = $this->service('2027-03-01 00:30');
        $this->assertSame('2027-02-28 17:30:00', DB::table('internet_services')->where('id', $service->id)->value('installed_at'), 'Tersimpan UTC: masih Februari.');
        $this->at('2027-03-01 06:00');

        $this->generate();

        $this->assertSame(0, DB::table('invoices')->where('period_month', 2)->count(), 'Aktivasi 1 Maret WIB bukan tagihan Februari.');
        $this->assertSame('120000.00', $this->invoiceOf($service, 2027, 3)['subtotal']);

        $this->setting('timezone', 'Asia/Jayapura');
        $east = $this->service('2027-03-31 23:30');
        $this->at('2027-04-01 00:20');
        $this->generate();
        $this->assertSame('2027-04-01', $this->invoiceOf($east, 2027, 4)['start'], '23.30 WIB = 01.30 WIT, sudah 1 April.');
        $this->assertSame(0, DB::table('invoices')->where('internet_service_id', $east->id)->where('period_month', 3)->count());
    }

    public function test_running_twice_does_not_duplicate_and_numbers_are_per_tenant(): void
    {
        $first = $this->service('2026-10-01 08:00');
        $second = $this->service('2026-10-02 08:00');
        $this->at('2027-01-01 00:20');

        $this->assertSame(['created' => 2, 'existing' => 0, 'skipped' => 0], $this->generate());
        $this->assertSame(['created' => 0, 'existing' => 2, 'skipped' => 0], $this->generate());
        $this->at('2027-01-17 00:20');
        $this->assertSame(['created' => 0, 'existing' => 2, 'skipped' => 0], $this->generate());

        $this->assertSame(['INV-202701-00001', 'INV-202701-00002'], [$this->invoiceOf($first, 2027, 1)['number'], $this->invoiceOf($second, 2027, 1)['number']]);
        $this->assertSame(2, DB::table('invoices')->count());

        $other = Tenant::factory()->create();
        $otherService = InternetService::factory()->create(['tenant_id' => $other->id, 'status' => 'active', 'installed_at' => '2026-10-01 01:00:00', 'billing_package_id' => BillingPackage::factory()->create(['tenant_id' => $other->id])->id]);
        app(BillingService::class)->generateInvoices($other->id, now());
        $this->assertSame('INV-202701-00001', DB::table('invoices')->where('internet_service_id', $otherService->id)->value('invoice_number'));
    }

    public function test_the_database_refuses_a_second_invoice_for_a_period(): void
    {
        $service = $this->service('2026-10-01 08:00');
        $this->at('2027-01-01 00:20');
        $this->generate();

        $this->expectException(QueryException::class);
        app(TenantContext::class)->run($this->tenant->id, fn () => Invoice::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $service->customer_id, 'internet_service_id' => $service->id,
            'period_year' => 2027, 'period_month' => 1,
        ]));
    }

    public function test_which_services_are_billed(): void
    {
        Log::spy();
        $isolated = $this->service('2026-10-01 08:00', 'isolated');
        $pending = $this->service('2026-10-01 08:00', 'pending', ['installed_at' => null]);
        $terminated = $this->service('2026-10-01 08:00', 'terminated');
        $yearly = $this->service('2026-10-01 08:00', 'active', ['billing_cycle' => 'yearly']);
        $this->at('2027-01-01 00:20');

        $this->assertSame(['created' => 1, 'existing' => 0, 'skipped' => 1], $this->generate());
        $this->assertSame('120000.00', $this->invoiceOf($isolated, 2027, 1)['subtotal'], 'Layanan isolir tetap ditagih.');
        $this->assertSame(0, DB::table('invoices')->whereIn('internet_service_id', [$pending->id, $terminated->id, $yearly->id])->count());
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $context['internet_service_id'] === $yearly->id && str_contains($context['reason'], 'yearly'))->once();
    }

    public function test_tax_and_price_come_from_the_package(): void
    {
        $this->package->update(['price' => '250000', 'tax_percentage' => '0']);
        $service = $this->service('2026-10-01 08:00');
        $this->at('2027-01-01 00:20');

        $this->generate();

        $this->assertSame(['250000.00', '0.00', '250000.00'], array_values(array_intersect_key($this->invoiceOf($service, 2027, 1), array_flip(['subtotal', 'tax', 'total']))));
    }
}
