<?php

namespace Tests\Feature\Billing;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Jobs\DisconnectServiceSession;
use App\Modules\Network\Services\RadiusProvisioner;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The real queue path (database queue and queue:work): a router that is
 * down makes the session cut fail; the job is tried 5 times with backoff,
 * then lands in failed_jobs and becomes an alert the NOC retries from
 * System Status (decisions ISO-E, ISO-F).
 */
class IsolationRetryTest extends PaymentTestCase
{
    private FakeRouterDriver $fake;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        Log::spy();
        $this->useRouter((new FakeRouterDriver)->markUnreachable($this->router->ip_address));
    }

    /**
     * A plain instance, not the scoped one: the worker forgets scoped
     * instances before every job.
     */
    private function useRouter(FakeRouterDriver $fake): void
    {
        $this->fake = $fake;
        $this->app->instance(RouterDriver::class, $fake);
    }

    private function work(): void
    {
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--queue' => 'default']);
    }

    private function later(int $seconds): void
    {
        Carbon::setTestNow(now()->addSeconds($seconds));
    }

    private function attempts(): int
    {
        return count($this->fake->calls('disconnectSession'));
    }

    public function test_a_failing_session_cut_is_retried_with_backoff_then_alerts_the_noc(): void
    {
        $this->at('2026-12-14 01:05');
        Artisan::call('billing:isolate');
        $this->assertSame(1, DB::table('jobs')->count(), 'Satu job per layanan.');

        $this->work();
        $this->assertSame('isolated', DB::table('internet_services')->where('id', $this->service->id)->value('status'));
        $this->work();
        $this->assertSame(RadiusProvisioner::isolationGroup($this->tenant->id), DB::table('radusergroup')->where('username', $this->service->username)->value('groupname'));

        $this->work();
        $this->assertSame(1, $this->attempts());
        $this->assertSame(1, DB::table('jobs')->value('attempts'), 'Gagal, kembali ke antrean.');

        $this->later(29);
        $this->work();
        $this->assertSame(1, $this->attempts(), 'Belum 30 detik: belum dicoba.');

        foreach ([1, 120, 600, 1800] as $wait) {
            $this->later($wait);
            $this->work();
        }

        $this->assertSame(5, $this->attempts());
        $this->assertSame(0, DB::table('jobs')->count());
        $failed = DB::table('failed_jobs')->sole();
        $this->assertSame(DisconnectServiceSession::class, json_decode($failed->payload)->displayName);
        $alert = DB::table('system_alerts')->sole();
        $this->assertSame(
            [$this->tenant->id, 'router_disconnect', "Sesi PPPoE {$this->service->username} tidak bisa diputus", $failed->uuid, null],
            [$alert->tenant_id, $alert->type, $alert->title, $alert->failed_job_uuid, $alert->resolved_at],
        );
        $this->assertStringContainsString('tidak bisa dihubungi', $alert->error);
        Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context = []) => $message === 'Job antrean gagal permanen.' && $context['uuid'] === $failed->uuid)->once();

        $this->useRouter((new FakeRouterDriver)->withActiveSession($this->router->ip_address, $this->service->username));
        $noc = $this->userWithRole(SystemRole::Noc, $this->tenant);
        $this->signIn($noc)->from(route('system-status.index'))
            ->post(route('system-status.alerts.retry', $alert->id))
            ->assertRedirect(route('system-status.index'))->assertSessionHas('status');

        $this->assertSame([0, 1], [DB::table('failed_jobs')->count(), DB::table('jobs')->count()]);
        $this->work();
        $this->fake->assertCalled('disconnectSession', fn ($call) => $call->arguments[1] === $this->service->username, times: 1);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(['retried', $noc->id], array_values((array) DB::table('system_alerts')->select('resolution', 'resolved_by')->sole()));
    }

    public function test_a_second_failure_of_the_same_session_adds_to_the_open_alert(): void
    {
        $this->at('2026-12-14 01:05');

        foreach ([1, 2] as $round) {
            DisconnectServiceSession::dispatch($this->tenant->id, $this->router->id, $this->service->username);

            for ($try = 1; $try <= 5; $try++) {
                $this->work();
                $this->later(1800);
            }
        }

        $this->assertSame(2, DB::table('failed_jobs')->count());
        $this->assertSame([1, 2], [DB::table('system_alerts')->count(), DB::table('system_alerts')->value('occurrences')]);
        $this->assertSame(DB::table('failed_jobs')->latest('id')->value('uuid'), DB::table('system_alerts')->value('failed_job_uuid'), 'Coba lagi memakai kegagalan terakhir.');
    }
}
