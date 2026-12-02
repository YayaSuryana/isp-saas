<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Jobs\IsolateService;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Services\InternetServiceStatus;
use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Services\RadiusProvisioner;
use App\Shared\Integrations\RecordedCall;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Auto-isolation and restoration (decisions ISO-B to ISO-G). The December
 * invoice (Rp133.200) is due on 10 December; with 3 grace days the
 * service is overdue from 14 December, isolated at the first run after
 * 01:00 WIB. Queue: sync, so the jobs, RADIUS and the session cut run in
 * the call.
 */
class AutoIsolationTest extends PaymentTestCase
{
    private int $keuangan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->keuangan = $this->userWithRole(SystemRole::Keuangan, $this->tenant)->id;
        $this->router()->withActiveSession($this->router->ip_address, $this->service->username);
        app(RadiusProvisioner::class)->syncTenants($this->tenant->id);
        $this->router()->resetCalls();
    }

    private function router(): FakeRouterDriver
    {
        return app(RouterDriver::class);
    }

    private function isolate(array $options = []): string
    {
        Artisan::call('billing:isolate', $options);

        return Artisan::output();
    }

    private function serviceStatus(): string
    {
        return DB::table('internet_services')->where('id', $this->service->id)->value('status');
    }

    private function radiusGroup(): ?string
    {
        return DB::table('radusergroup')->where('username', $this->service->username)->value('groupname');
    }

    private function pay(Invoice|int $invoice, string $amount, string $reference): void
    {
        app(TenantContext::class)->run($this->tenant->id, fn () => app(PaymentService::class)->recordCashier(
            $invoice instanceof Invoice ? $invoice->id : $invoice, $amount, $this->cash->id, $reference, null, $this->keuangan,
        ));
    }

    private function disconnects(): int
    {
        return count($this->router()->calls('disconnectSession'));
    }

    public function test_an_overdue_invoice_isolates_the_service_through_radius_and_the_router(): void
    {
        $this->at('2026-12-14 01:05');

        $this->assertStringContainsString('1 isolir dan 0 buka isolir diantrekan', $this->isolate());

        $this->assertSame('isolated', $this->serviceStatus());
        $this->assertSame(RadiusProvisioner::isolationGroup($this->tenant->id), $this->radiusGroup());
        $this->router()->assertCalled('disconnectSession', fn (RecordedCall $call) => $call->arguments[0]->host === $this->router->ip_address && $call->arguments[1] === $this->service->username, times: 1);

        $isolation = DB::table('service_isolations')->sole();
        $this->assertSame([$this->service->id, [$this->invoice->id], null], [$isolation->internet_service_id, json_decode($isolation->invoice_ids), $isolation->restored_at]);
        $audit = DB::table('audit_logs')->where('auditable_id', $this->service->id)->where('action', 'updated')->latest('id')->first();
        $this->assertNull($audit->user_id, 'Pelaku: sistem.');
        $values = json_decode($audit->new_values, true);
        ksort($values);
        $this->assertSame(['reason' => "Isolir otomatis: tagihan {$this->invoice->invoice_number} lewat jatuh tempo dan masa tenggang", 'status' => 'isolated'], $values);
        $this->assertSame([1, 0], array_values((array) DB::table('isolation_runs')->select('isolations_queued', 'restorations_queued')->sole()));
    }

    public function test_nothing_happens_within_the_grace_period_or_before_the_isolation_time(): void
    {
        $this->at('2026-12-13 23:50');
        $this->isolate();
        $this->assertSame('active', $this->serviceStatus(), 'Tanggal 13: masih masa tenggang.');

        $this->at('2026-12-14 00:55');
        $this->assertStringContainsString('Tidak ada tenant yang dijalankan', $this->isolate());
        $this->assertSame(['active', 0], [$this->serviceStatus(), DB::table('isolation_runs')->where('run_date', '2026-12-14')->count()], 'Belum pukul 01:00.');

        $this->at('2026-12-14 01:00');
        $this->isolate();
        $this->assertSame('isolated', $this->serviceStatus());
    }

    public function test_running_twice_changes_nothing_the_second_time(): void
    {
        $this->at('2026-12-14 01:05');
        $this->isolate();
        $this->at('2026-12-14 01:20');
        $this->isolate();
        $this->isolate(['--force' => true]);
        IsolateService::dispatch($this->tenant->id, $this->service->id);

        $this->assertSame(1, DB::table('service_isolations')->count());
        $this->assertSame(1, $this->disconnects());
        $this->assertSame(1, DB::table('audit_logs')->where('auditable_id', $this->service->id)->where('new_values->status', 'isolated')->count());
        $this->assertSame(1, DB::table('isolation_runs')->count());
    }

    public function test_paying_restores_the_service_and_cuts_the_session_again(): void
    {
        $this->at('2026-12-14 01:05');
        $this->isolate();
        $this->at('2026-12-14 10:00');

        $this->pay($this->invoice, '133200', 'KAS-1');

        $this->assertSame('active', $this->serviceStatus());
        $this->assertSame(RadiusProvisioner::pppGroup($this->tenant->id, $this->profile->id), $this->radiusGroup());
        $this->assertSame(2, $this->disconnects(), 'Diputus saat isolir dan saat dibuka, agar otentikasi ulang.');
        $this->assertSame('paid', DB::table('service_isolations')->value('restore_reason'));
        $this->assertSame('Buka isolir otomatis: tagihan yang lewat jatuh tempo sudah lunas', json_decode(DB::table('audit_logs')->where('auditable_id', $this->service->id)->latest('id')->value('new_values'), true)['reason']);
    }

    public function test_a_partial_payment_does_not_restore(): void
    {
        $this->at('2026-12-14 01:05');
        $this->isolate();

        $this->pay($this->invoice, '100000', 'KAS-1');
        $this->assertSame('isolated', $this->serviceStatus(), 'Cicilan: masih ada sisa Rp33.200.');

        $this->pay($this->invoice, '33200', 'KAS-2');
        $this->assertSame('active', $this->serviceStatus());
    }

    public function test_another_overdue_invoice_keeps_the_service_isolated(): void
    {
        $november = app(TenantContext::class)->run($this->tenant->id, fn () => Invoice::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $this->service->customer_id, 'internet_service_id' => $this->service->id,
            'period_year' => 2026, 'period_month' => 11, 'due_date' => '2026-11-10', 'total' => 133200,
        ]));
        $this->at('2026-12-14 01:05');
        $this->isolate();
        $this->assertSame([$november->id, $this->invoice->id], json_decode(DB::table('service_isolations')->value('invoice_ids')));

        $this->pay($this->invoice, '133200', 'KAS-1');
        $this->assertSame('isolated', $this->serviceStatus(), 'November masih menunggak.');

        $this->pay($november, '133200', 'KAS-2');
        $this->assertSame('active', $this->serviceStatus());
    }

    public function test_a_manual_isolation_is_not_restored_by_a_payment(): void
    {
        $this->at('2026-12-12 09:00');
        app(TenantContext::class)->run($this->tenant->id, fn () => app(InternetServiceStatus::class)->isolate($this->service->id, 'Isolir manual'));

        $this->pay($this->invoice, '133200', 'KAS-1');

        $this->assertSame('isolated', $this->serviceStatus());
        $this->assertSame(0, DB::table('service_isolations')->count());
    }

    public function test_a_manual_restore_while_still_overdue_lasts_until_the_next_daily_run(): void
    {
        $this->at('2026-12-14 01:05');
        $this->isolate();
        $this->at('2026-12-14 09:00');
        app(TenantContext::class)->run($this->tenant->id, fn () => app(InternetServiceStatus::class)->restore($this->service->id, 'Buka isolir manual'));

        $this->at('2026-12-14 15:00');
        $this->isolate();
        $this->assertSame('active', $this->serviceStatus(), 'Putaran hari ini sudah jalan.');

        $this->at('2026-12-15 01:05');
        $this->isolate();
        $this->assertSame('isolated', $this->serviceStatus());
        $this->assertSame([['manual'], 1], [
            DB::table('service_isolations')->whereNotNull('restored_at')->pluck('restore_reason')->all(),
            DB::table('service_isolations')->whereNull('restored_at')->count(),
        ]);
    }

    public function test_the_daily_run_restores_a_service_whose_restore_job_was_lost(): void
    {
        $this->at('2026-12-14 01:05');
        $this->isolate();
        DB::table('invoices')->where('id', $this->invoice->id)->update(['status' => 'paid', 'paid_at' => now()]);

        $this->at('2026-12-15 01:05');
        $this->assertStringContainsString('0 isolir dan 1 buka isolir diantrekan', $this->isolate());

        $this->assertSame('active', $this->serviceStatus());
        $this->assertSame('reconcile', DB::table('service_isolations')->value('restore_reason'));
    }

    public function test_time_and_grace_follow_the_tenant_settings(): void
    {
        $this->setting('timezone', 'Asia/Jayapura');
        $this->setting('isolation_time', '06:30');
        $this->setting('isolation_grace_days', '5');

        $this->at('2026-12-15 05:00');
        $this->isolate();
        $this->assertSame('active', $this->serviceStatus(), '15 Desember: masih dalam tenggang 5 hari.');

        $this->at('2026-12-16 04:25');
        $this->isolate();
        $this->assertSame('active', $this->serviceStatus(), '04.25 WIB = 06.25 WIT, belum 06.30.');

        $this->at('2026-12-16 04:35');
        $this->isolate();
        $this->assertSame('isolated', $this->serviceStatus());
        $this->assertSame('2026-12-16', DB::table('isolation_runs')->where('isolations_queued', 1)->value('run_date'));
    }
}
