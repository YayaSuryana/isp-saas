<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Jobs\RunBillingCycle;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * billing:run queues one RunBillingCycle per tenant; the scheduler runs it
 * daily at 00:15 WIB.
 */
class BillingRunCommandTest extends BillingTestCase
{
    public function test_queues_one_job_per_tenant(): void
    {
        Queue::fake();

        $this->artisan('billing:run')->expectsOutputToContain('tenant diantrekan untuk siklus tagihan.')->assertSuccessful();

        Queue::assertPushed(RunBillingCycle::class, fn (RunBillingCycle $job) => $job->tenantId === $this->tenant->id);
        Queue::assertPushed(RunBillingCycle::class, DB::table('tenants')->count());
    }

    public function test_sync_run_creates_invoices_and_penalties(): void
    {
        $this->setting('penalty_amount', '15000');
        $this->service('2026-10-01 08:00');
        $this->at('2027-01-01 00:20');

        $this->artisan('billing:run', ['--tenant' => [$this->tenant->id], '--sync' => true])
            ->expectsOutput("Tenant {$this->tenant->id}: 1 invoice dibuat, 0 sudah ada, 0 layanan dilewati; denda 0 diperiksa, 0 berubah.")
            ->assertSuccessful();

        $this->at('2027-01-14 00:20');
        $this->artisan('billing:run', ['--tenant' => [$this->tenant->id], '--sync' => true])
            ->expectsOutput("Tenant {$this->tenant->id}: 0 invoice dibuat, 1 sudah ada, 0 layanan dilewati; denda 1 diperiksa, 1 berubah.")
            ->assertSuccessful();
    }

    public function test_scheduled_daily_after_midnight_wib(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'billing:run'));

        $this->assertNotNull($event);
        $this->assertSame('15 0 * * *', $event->expression);
        $this->assertSame('Asia/Jakarta', $event->timezone);
    }
}
