<?php

namespace Tests\Feature\Network;

use App\Modules\Core\Models\Setting;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Customer\Services\InternetServiceStatus;
use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Jobs\DisconnectServiceSession;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use App\Modules\Network\Services\RadiusProvisioner;
use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RecordedCall;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Internet services in the FreeRADIUS tables (S3.4): mapping per status,
 * idempotent sync, isolation (decision ISO-A), nas from routers.
 * Listeners run synchronously in tests (QUEUE_CONNECTION=sync).
 */
class RadiusProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private Router $router;

    private RouterProfile $profile;

    private InternetService $service;

    private int $tenantId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->router = Router::factory()->create(['ip_address' => '10.20.1.1', 'api_password' => 'rahasia-api']);
        $this->tenantId = $this->router->tenant_id;
        $this->profile = RouterProfile::factory()->create(['tenant_id' => $this->tenantId, 'router_id' => $this->router->id, 'name' => 'HF-20M', 'rate_limit' => '20M/20M']);
        $this->service = $this->newService('nus00001', 'active', '10.10.0.10');
    }

    private function newService(string $username, string $status, ?string $staticIp = null): InternetService
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenantId, 'branch_id' => $this->router->branch_id, 'area_id' => $this->router->area_id]);

        return InternetService::factory()->create([
            'tenant_id' => $this->tenantId, 'customer_id' => $customer->id, 'router_id' => $this->router->id,
            'profile_id' => $this->profile->id, 'username' => $username, 'password' => 'sandi-'.$username,
            'static_ip' => $staticIp, 'status' => $status,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function attributes(string $table, string $username): array
    {
        return DB::table($table)->where('username', $username)->orderBy('attribute')->pluck('value', 'attribute')->all();
    }

    private function groupOf(string $username): ?string
    {
        return DB::table('radusergroup')->where('username', $username)->value('groupname');
    }

    private function fakeRouter(): FakeRouterDriver
    {
        return app(RouterDriver::class);
    }

    public function test_active_service_gets_password_static_ip_rate_and_profile_group(): void
    {
        $group = RadiusProvisioner::pppGroup($this->tenantId, $this->profile->id);

        $this->assertSame(['Cleartext-Password' => 'sandi-nus00001'], $this->attributes('radcheck', 'nus00001'));
        $this->assertSame(['Framed-IP-Address' => '10.10.0.10', 'Mikrotik-Rate-Limit' => '20M/20M'], $this->attributes('radreply', 'nus00001'));
        $this->assertSame($group, $this->groupOf('nus00001'));
        $this->assertSame(['Mikrotik-Group' => 'HF-20M'], DB::table('radgroupreply')->where('groupname', $group)->pluck('value', 'attribute')->all());
        $this->assertSame([$this->tenantId], DB::table('radcheck')->where('username', 'nus00001')->pluck('tenant_id')->all());
        $this->assertSame(':=', DB::table('radcheck')->where('username', 'nus00001')->value('op'));
    }

    public function test_pending_and_terminated_services_are_not_in_radius(): void
    {
        $this->newService('nus00002', 'pending');
        $this->newService('nus00003', 'terminated');

        foreach (['radcheck', 'radreply', 'radusergroup'] as $table) {
            $this->assertSame(0, DB::table($table)->whereIn('username', ['nus00002', 'nus00003'])->count(), $table);
        }
    }

    public function test_sync_is_idempotent(): void
    {
        $this->newService('nus00002', 'isolated');
        $snapshot = fn () => collect(['radcheck', 'radreply', 'radusergroup', 'radgroupreply', 'radgroupcheck', 'nas'])
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->orderBy('id')->get()->map(fn ($row) => collect((array) $row)->except('id')->all())->all()])
            ->all();

        Artisan::call('radius:sync');
        $first = $snapshot();
        Artisan::call('radius:sync');
        Artisan::call('radius:sync', ['--tenant' => $this->tenantId]);

        $this->assertSame($first, $snapshot());
        $this->assertSame(2, DB::table('radcheck')->count());
    }

    public function test_isolation_moves_to_isolation_group_and_cuts_the_session(): void
    {
        $this->fakeRouter()->resetCalls();

        app(TenantContext::class)->run($this->tenantId, fn () => app(InternetServiceStatus::class)->isolate($this->service->id, 'tes'));

        $isolation = RadiusProvisioner::isolationGroup($this->tenantId);
        $this->assertSame($isolation, $this->groupOf('nus00001'));
        $this->assertSame(['Mikrotik-Group' => 'isolir', 'Mikrotik-Rate-Limit' => '256k/256k'], DB::table('radgroupreply')->where('groupname', $isolation)->orderBy('attribute')->pluck('value', 'attribute')->all());
        $this->assertSame(['Cleartext-Password' => 'sandi-nus00001'], $this->attributes('radcheck', 'nus00001'), 'Pelanggan isolir tetap bisa login ke profil isolir.');
        $this->fakeRouter()->assertCalled('disconnectSession', fn (RecordedCall $call) => $call->arguments[0]->host === '10.20.1.1'
            && $call->arguments[0]->password === 'rahasia-api' && $call->arguments[1] === 'nus00001', times: 1);

        app(TenantContext::class)->run($this->tenantId, fn () => app(InternetServiceStatus::class)->restore($this->service->id, 'tes'));

        $this->assertSame(RadiusProvisioner::pppGroup($this->tenantId, $this->profile->id), $this->groupOf('nus00001'));
        $this->fakeRouter()->assertCalled('disconnectSession', times: 2);
    }

    public function test_isolating_twice_changes_nothing(): void
    {
        $status = app(InternetServiceStatus::class);

        $this->assertTrue(app(TenantContext::class)->run($this->tenantId, fn () => $status->isolate($this->service->id, 'tes')));
        $this->assertFalse(app(TenantContext::class)->run($this->tenantId, fn () => $status->isolate($this->service->id, 'tes')));
        $this->assertTrue(app(TenantContext::class)->run($this->tenantId, fn () => $status->restore($this->service->id, 'tes')));
        $this->assertFalse(app(TenantContext::class)->run($this->tenantId, fn () => $status->restore($this->service->id, 'tes')), 'Layanan aktif tidak bisa dipulihkan lagi.');
    }

    public function test_isolation_profile_and_limit_come_from_tenant_settings(): void
    {
        Setting::factory()->create(['tenant_id' => $this->tenantId, 'group' => 'network', 'key' => 'isolir_profile', 'value' => 'blokir-tagihan']);
        Setting::factory()->create(['tenant_id' => $this->tenantId, 'group' => 'network', 'key' => 'isolir_rate_limit', 'value' => '128k/128k']);

        app(TenantContext::class)->run($this->tenantId, fn () => app(InternetServiceStatus::class)->isolate($this->service->id, 'tes'));

        $this->assertSame(
            ['Mikrotik-Group' => 'blokir-tagihan', 'Mikrotik-Rate-Limit' => '128k/128k'],
            DB::table('radgroupreply')->where('groupname', RadiusProvisioner::isolationGroup($this->tenantId))->orderBy('attribute')->pluck('value', 'attribute')->all(),
        );
    }

    public function test_terminating_or_deleting_removes_the_user_and_cuts_the_session(): void
    {
        $this->fakeRouter()->resetCalls();
        $other = $this->newService('nus00002', 'active');

        app(TenantContext::class)->run($this->tenantId, function () use ($other): void {
            $this->service->update(['status' => 'terminated']);
            $other->delete();
        });

        $this->assertSame([], $this->attributes('radcheck', 'nus00001'));
        $this->assertSame([], $this->attributes('radcheck', 'nus00002'));
        $this->assertNull($this->groupOf('nus00002'));
        $this->fakeRouter()->assertCalled('disconnectSession', times: 2);
    }

    public function test_username_change_removes_the_old_username(): void
    {
        app(TenantContext::class)->run($this->tenantId, fn () => $this->service->update(['username' => 'nus00001b']));

        $this->assertSame([], $this->attributes('radcheck', 'nus00001'));
        $this->assertSame(['Cleartext-Password' => 'sandi-nus00001'], $this->attributes('radcheck', 'nus00001b'));
    }

    public function test_password_change_reaches_radius_without_cutting_the_session(): void
    {
        $this->fakeRouter()->resetCalls();

        app(TenantContext::class)->run($this->tenantId, fn () => $this->service->update(['password' => 'sandi-baru']));

        $this->assertSame(['Cleartext-Password' => 'sandi-baru'], $this->attributes('radcheck', 'nus00001'));
        $this->fakeRouter()->assertNotCalled('disconnectSession');
    }

    public function test_router_is_registered_in_nas_with_a_kept_secret(): void
    {
        $nas = DB::table('nas')->where('router_id', $this->router->id)->first();
        $this->assertSame('10.20.1.1', $nas->nasname);
        $this->assertSame($this->tenantId, $nas->tenant_id);
        $this->assertSame(32, strlen($nas->secret));

        app(TenantContext::class)->run($this->tenantId, fn () => $this->router->update(['ip_address' => '10.20.1.2']));
        $updated = DB::table('nas')->where('router_id', $this->router->id)->first();
        $this->assertSame('10.20.1.2', $updated->nasname);
        $this->assertSame($nas->secret, $updated->secret);

        app(TenantContext::class)->run($this->tenantId, fn () => $this->router->delete());
        $this->assertSame(0, DB::table('nas')->where('router_id', $this->router->id)->count());
    }

    public function test_unreachable_router_keeps_radius_correct_and_alerts_after_last_try(): void
    {
        $this->fakeRouter()->markUnreachable('10.20.1.1');
        $job = new DisconnectServiceSession($this->tenantId, $this->router->id, 'nus00001');

        try {
            app()->call([$job, 'handle']);
            $this->fail('Router tak terjangkau seharusnya gagal.');
        } catch (ConnectionFailedException) {
        }

        $alert = $job->failureAlert(new ConnectionFailedException('Router 10.20.1.1:8728 tidak bisa dihubungi.'));

        $this->assertSame([$this->tenantId, 'router_disconnect', 'Sesi PPPoE nus00001 tidak bisa diputus', "router_disconnect:{$this->router->id}:nus00001"], [$alert->tenantId, $alert->type, $alert->title, $alert->dedupKey]);
        $this->assertSame([5, [30, 120, 600, 1800]], [$job->tries, $job->backoff]);
        $this->assertSame(RadiusProvisioner::pppGroup($this->tenantId, $this->profile->id), $this->groupOf('nus00001'), 'RADIUS tetap benar walau sesi tidak terputus.');
    }
}
