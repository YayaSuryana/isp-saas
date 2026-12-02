<?php

namespace Tests\Feature\Network;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Customer\CustomerScreenTestCase;

/**
 * Services menu (UI Services): routers per role (docs/rbac.md, Network),
 * plan limit max_routers, connection test and pull from the router through
 * the fake RouterDriver, RADIUS registration (nas).
 */
class RouterScreensTest extends CustomerScreenTestCase
{
    private function fakeRouter(): FakeRouterDriver
    {
        return app(RouterDriver::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function routerForm(array $overrides = []): array
    {
        return [
            'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id, 'name' => 'RTR-BDG-02',
            'ip_address' => '10.20.9.1', 'api_port' => '8728', 'api_user' => 'admin', 'api_password' => 'rahasia-api', ...$overrides,
        ];
    }

    private function serviceOnRouter(string $status = 'active'): InternetService
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id]);

        return InternetService::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'router_id' => $this->router->id,
            'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'status' => $status,
        ]);
    }

    public function test_list_shows_routers_with_state_services_and_radius(): void
    {
        $this->serviceOnRouter();
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->get(route('services.index'))->assertOk()
            ->assertSeeText('RTR-BDG')->assertSeeText('Belum dites')->assertDontSeeText('Tidak terjangkau')->assertSeeText('Terdaftar')
            ->assertSeeText('dari 1 berjalan')
            ->assertDontSee('href="'.route('services.routers.create').'"', false)
            ->assertDontSeeText('Sinkron RADIUS');

        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('services.index'))->assertForbidden();
    }

    public function test_noc_adds_a_router_within_the_plan_limit(): void
    {
        $this->tenant->update(['max_routers' => 1]);
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->from(route('services.routers.create'))->post(route('services.routers.store'), $this->routerForm())
            ->assertSessionHasErrors(['plan' => 'Batas plan tercapai: maksimal 1 router. Hubungi pengelola platform untuk menaikkan batas.']);

        $this->tenant->update(['max_routers' => 5]);
        $this->post(route('services.routers.store'), $this->routerForm())->assertRedirect();

        $router = DB::table('routers')->where('name', 'RTR-BDG-02')->first();
        $this->assertSame('unknown', $router->status);
        $this->assertNotSame('rahasia-api', $router->api_password, 'Password API tersimpan terenkripsi.');
        $this->assertSame('10.20.9.1', DB::table('nas')->where('router_id', $router->id)->value('nasname'));
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'created')->where('auditable_type', (new Router)->getMorphClass())->count());
    }

    public function test_router_validation(): void
    {
        Router::factory()->create(['ip_address' => '10.20.9.1']);
        $otherBranch = $this->branch();
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('services.routers.store'), $this->routerForm(['name' => 'RTR-BDG', 'api_port' => '70000', 'api_password' => '']))
            ->assertSessionHasErrors([
                'name' => 'Nama router sudah dipakai di ISP ini.',
                'ip_address' => 'Alamat IP sudah dipakai router lain (RADIUS mengenali router dari IP-nya).',
                'api_port' => 'Port API antara 1 dan 65535.',
                'api_password' => 'Password API wajib diisi.',
            ]);
        $this->post(route('services.routers.store'), $this->routerForm(['ip_address' => '10.20.9.300', 'branch_id' => $otherBranch->id]))
            ->assertSessionHasErrors(['ip_address' => 'Alamat IP harus IPv4.', 'area_id' => 'Area harus berada di cabang yang dipilih.']);
    }

    public function test_update_keeps_the_password_and_moves_nas_with_the_ip(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Teknisi));
        $before = DB::table('routers')->where('id', $this->router->id)->value('api_password');

        $this->put(route('services.routers.update', $this->router), $this->routerForm(['name' => 'RTR-BDG', 'ip_address' => '10.20.1.77', 'api_password' => '']))
            ->assertRedirect(route('services.routers.show', $this->router))
            ->assertSessionHas('status', fn (string $message) => str_contains($message, 'restart FreeRADIUS'));

        $this->assertSame($before, DB::table('routers')->where('id', $this->router->id)->value('api_password'));
        $this->assertSame('10.20.1.77', DB::table('nas')->where('router_id', $this->router->id)->value('nasname'));
        $this->delete(route('services.routers.destroy', $this->router))->assertForbidden();
    }

    public function test_delete_only_without_running_services(): void
    {
        $service = $this->serviceOnRouter();
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->from(route('services.routers.show', $this->router))->delete(route('services.routers.destroy', $this->router))
            ->assertSessionHasErrors(['delete' => 'RTR-BDG masih dipakai 1 layanan yang belum berhenti. Pindahkan atau hentikan layanannya dulu.']);

        DB::table('internet_services')->where('id', $service->id)->update(['status' => 'terminated']);
        $this->delete(route('services.routers.destroy', $this->router))->assertRedirect(route('services.index'));

        $this->assertSoftDeleted('routers', ['id' => $this->router->id]);
        $this->assertSame(0, DB::table('nas')->where('router_id', $this->router->id)->count());
    }

    public function test_connection_test_records_state_for_any_viewer(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->post(route('services.routers.test', $this->router))->assertSessionHas('status', 'Koneksi ke RTR-BDG berhasil; resource diperbarui.');
        $router = DB::table('routers')->where('id', $this->router->id)->first();
        $this->assertSame('online', $router->status);
        $this->assertSame(12, json_decode($router->stats, true)['cpu_percent']);
        $this->get(route('services.routers.show', $this->router))->assertOk()->assertSeeText('Terhubung')->assertSeeText('12%')->assertSeeText('RouterOS 7.14.3');

        $this->fakeRouter()->markUnreachable($router->ip_address);
        $this->post(route('services.routers.test', $this->router))->assertSessionHasErrors('delete');
        $this->assertSame('offline', DB::table('routers')->where('id', $this->router->id)->value('status'));
        $this->get(route('services.routers.show', $this->router))->assertSeeText('Tidak terjangkau')->assertSeeText('tidak bisa dihubungi');
    }

    public function test_pull_from_router_updates_profiles_pools_and_radius(): void
    {
        $legacy = RouterProfile::factory()->create(['tenant_id' => $this->tenant->id, 'router_id' => $this->router->id, 'name' => 'Lama', 'mikrotik_id' => '*99']);
        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->post(route('services.routers.sync', $this->router))->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Noc));
        $this->post(route('services.routers.sync', $this->router))
            ->assertSessionHas('status', fn (string $message) => str_contains($message, '5 profil, 2 IP pool, 1 profil dinonaktifkan'));

        $profiles = DB::table('router_profiles')->where('router_id', $this->router->id)->pluck('is_active', 'name')->all();
        $this->assertTrue($profiles['HF-20M']);
        $this->assertTrue($profiles['HF-100M']);
        $this->assertFalse($profiles['Lama']);
        $this->assertSame('*2', DB::table('router_profiles')->where('id', $this->profile->id)->value('mikrotik_id'), 'Profil tanpa ID diambil alih menurut nama.');
        $this->assertSame(['pool-isolir', 'pool-pppoe'], DB::table('ip_pools')->where('router_id', $this->router->id)->orderBy('name')->pluck('name')->all());
        $this->assertNotNull($legacy->fresh());
    }

    public function test_pull_failure_changes_nothing(): void
    {
        $this->fakeRouter()->markUnreachable($this->router->ip_address);
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->post(route('services.routers.sync', $this->router))->assertSessionHasErrors('delete');
        $this->assertSame(0, DB::table('ip_pools')->count());
    }

    public function test_radius_secret_only_for_network_managers(): void
    {
        $secret = DB::table('nas')->where('router_id', $this->router->id)->value('secret');

        $this->signIn($this->userWithRole(SystemRole::Noc));
        $this->get(route('services.routers.show', $this->router))->assertOk()->assertSee($secret);

        $this->signIn($this->userWithRole(SystemRole::Helpdesk));
        $this->get(route('services.routers.show', $this->router))->assertOk()->assertDontSee($secret)->assertSeeText('Hanya untuk pengelola jaringan');
    }

    public function test_radius_sync_button(): void
    {
        $this->serviceOnRouter();
        DB::table('radcheck')->delete();
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('services.radius-sync'))->assertSessionHas('status', fn (string $message) => str_contains($message, '1 layanan'));
        $this->assertSame(1, DB::table('radcheck')->count());
    }

    public function test_branch_user_only_sees_own_branch_routers(): void
    {
        $otherBranch = $this->branch();
        $foreign = Router::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $otherBranch->id, 'area_id' => Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $otherBranch->id])->id, 'name' => 'RTR-GRT']);
        $this->signIn($this->userWithRole(SystemRole::Teknisi, branch: $this->branchA));

        $this->get(route('services.index'))->assertOk()->assertSeeText('RTR-BDG')->assertDontSeeText('RTR-GRT');
        $this->get(route('services.routers.show', $foreign))->assertNotFound();
    }
}
