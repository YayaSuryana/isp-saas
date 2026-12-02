<?php

namespace Tests\Feature\Billing;

use App\Modules\Customer\Models\InternetService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Late penalties from the tenant's billing settings (decision BIL-A): fixed,
 * per day with a cap, percent of subtotal; 3-day grace after the due date;
 * recomputed, never added twice; paid invoices untouched.
 */
class LatePenaltyTest extends BillingTestCase
{
    private InternetService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = $this->service('2026-10-01 08:00');
        $this->at('2027-01-01 00:20');
        $this->generate();
    }

    private function january(): array
    {
        return $this->invoiceOf($this->service, 2027, 1);
    }

    public function test_no_penalty_until_the_tenant_sets_an_amount(): void
    {
        $this->at('2027-01-25 00:20');

        $this->penalties();

        $this->assertSame('0.00', $this->january()['penalty']);
    }

    public function test_fixed_penalty_after_grace_once(): void
    {
        $this->setting('penalty_amount', '15000');

        foreach (['2027-01-10 00:20', '2027-01-13 23:00'] as $notYet) {
            $this->at($notYet);
            $this->penalties();
            $this->assertSame('0.00', $this->january()['penalty'], "{$notYet}: jatuh tempo 10 Januari + tenggang 3 hari.");
        }

        $this->at('2027-01-14 00:20');
        $this->assertSame(['checked' => 1, 'changed' => 1], $this->penalties());
        $this->assertSame(['15000.00', '148200.00'], [$this->january()['penalty'], $this->january()['total']]);

        $this->penalties();
        $this->at('2027-01-30 00:20');
        $this->assertSame(['checked' => 1, 'changed' => 0], $this->penalties(), 'Dihitung ulang, tidak ditambah.');
        $this->assertSame('148200.00', $this->january()['total']);
    }

    public function test_per_day_penalty_stops_at_the_cap(): void
    {
        $this->setting('penalty_type', 'per_day');
        $this->setting('penalty_amount', '2000');
        $this->setting('penalty_max', '10000');

        foreach (['2027-01-14' => '2000.00', '2027-01-16' => '6000.00', '2027-01-18' => '10000.00', '2027-02-20' => '10000.00'] as $day => $expected) {
            $this->at("{$day} 00:20");
            $this->penalties();
            $this->assertSame($expected, $this->january()['penalty'], $day);
        }
        $this->assertSame('143200.00', $this->january()['total']);
    }

    public function test_percent_penalty_is_of_the_subtotal_and_rounds_half_up(): void
    {
        $this->setting('penalty_type', 'percent');
        $this->setting('penalty_amount', '5');
        $prorated = $this->service('2027-01-20 10:00');
        $this->at('2027-01-21 00:20');
        $this->generate();

        $this->at('2027-02-05 00:20');
        $this->penalties();

        $this->assertSame('6000.00', $this->january()['penalty'], '5% dari 120.000, bukan dari 133.200.');
        $this->assertSame('2323.00', $this->invoiceOf($prorated, 2027, 1)['penalty'], 'Jatuh tempo 28 Januari: 5% dari 46.452 = 2.322,6.');
        $this->setting('penalty_amount', '2.5');
        $this->penalties();
        $this->assertSame('3000.00', $this->january()['penalty'], 'Persentase boleh desimal dengan titik.');
    }

    public function test_paid_and_cancelled_invoices_are_never_penalised(): void
    {
        $this->setting('penalty_amount', '15000');
        DB::table('invoices')->update(['status' => 'paid', 'paid_at' => now()]);
        $cancelled = $this->service('2026-11-01 08:00');
        $this->generate();
        DB::table('invoices')->where('internet_service_id', $cancelled->id)->update(['status' => 'cancelled']);

        $this->at('2027-01-20 00:20');
        $this->assertSame(['checked' => 0, 'changed' => 0], $this->penalties());
        $this->assertSame(['0.00', '133200.00', 'paid'], [$this->january()['penalty'], $this->january()['total'], $this->january()['status']]);
    }

    public function test_changing_the_rules_updates_unpaid_invoices(): void
    {
        $this->setting('penalty_amount', '15000');
        $this->at('2027-01-20 00:20');
        $this->penalties();

        $this->setting('penalty_amount', '0');
        $this->penalties();

        $this->assertSame(['0.00', '133200.00'], [$this->january()['penalty'], $this->january()['total']]);
    }

    public function test_invalid_settings_fall_back_to_defaults_and_are_logged(): void
    {
        Log::spy();
        $this->setting('penalty_amount', '15.000');
        $this->setting('penalty_grace_days', 'tiga');
        $this->at('2027-01-20 00:20');

        $this->penalties();

        $this->assertSame('0.00', $this->january()['penalty'], '"15.000" bukan angka desimal; bawaan 0.');
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $context['key'] === 'billing.penalty_amount' && $context['value'] === '15.000')->once();
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $context['key'] === 'billing.penalty_grace_days')->once();
    }
}
