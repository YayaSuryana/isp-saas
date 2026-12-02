<?php

namespace App\Modules\Network\Http\Controllers;

use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Customer\Services\InternetServiceDirectory;
use App\Modules\Network\Http\Requests\RouterRequest;
use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use App\Modules\Network\Services\RadiusProvisioner;
use App\Modules\Network\Services\RouterService;
use App\Shared\Integrations\IntegrationException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * Services menu (UI Services session): routers with their connection state,
 * PPP profiles, IP pools, and RADIUS registration. Router actions go through
 * RouterDriver (the fake driver until the MikroTik driver exists).
 */
class RouterController
{
    public function __construct(
        private RouterService $routers,
        private LocationDirectory $locations,
    ) {}

    public function index(Request $request, InternetServiceDirectory $services): View
    {
        $routers = Router::query()->withCount('profiles')->orderBy('name')->get();
        $counts = $services->countsByRouter();

        return view('network::routers.index', [
            'routers' => $routers,
            'counts' => $counts,
            'branches' => $this->locations->branches(),
            'areas' => collect($this->locations->areas())->pluck('name', 'id')->all(),
            'registered' => DB::table('nas')->whereIn('router_id', $routers->modelKeys() ?: [0])->pluck('router_id')->flip()->all(),
            'stats' => [
                'routers' => $routers->count(),
                'online' => $routers->where('status', RouterService::STATUS_ONLINE)->count(),
                'activeServices' => array_sum(array_map(fn (array $count) => $count['active'], array_intersect_key($counts, array_flip($routers->modelKeys())))),
            ],
        ]);
    }

    public function show(Router $router, InternetServiceDirectory $services): View
    {
        return view('network::routers.show', [
            'router' => $router,
            'branchName' => $this->locations->branches()[$router->branch_id] ?? '–',
            'areaName' => $this->locations->areaName($router->area_id) ?? '–',
            'profiles' => RouterProfile::query()->where('router_id', $router->id)->orderByDesc('is_active')->orderBy('name')->get(),
            'pools' => IpPool::query()->where('router_id', $router->id)->orderBy('name')->get(),
            'nas' => DB::table('nas')->where('router_id', $router->id)->first(['nasname', 'secret']),
            'serviceCounts' => $services->countsByRouter()[$router->id] ?? ['running' => 0, 'active' => 0],
        ]);
    }

    public function create(): View
    {
        return view('network::routers.form', $this->formData(new Router(['api_port' => 8728, 'api_user' => 'admin'])));
    }

    public function store(RouterRequest $request): RedirectResponse
    {
        $router = $this->routers->create($request->routerAttributes());

        return redirect()->route('services.routers.show', $router)
            ->with('status', "Router {$router->name} disimpan dan didaftarkan ke RADIUS. Restart FreeRADIUS agar router ini diterima, lalu tes koneksi.");
    }

    public function edit(Router $router): View
    {
        return view('network::routers.form', $this->formData($router));
    }

    public function update(RouterRequest $request, Router $router): RedirectResponse
    {
        $ipChanged = $router->ip_address !== $request->routerAttributes()['ip_address'];
        $this->routers->update($router, $request->routerAttributes());

        return redirect()->route('services.routers.show', $router)->with('status', "Router {$router->name} diperbarui."
            .($ipChanged ? ' IP berubah: restart FreeRADIUS agar alamat baru diterima.' : ''));
    }

    public function destroy(Router $router): RedirectResponse
    {
        try {
            $this->routers->delete($router);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['delete' => $exception->getMessage()]);
        }

        return redirect()->route('services.index')->with('status', "Router {$router->name} dihapus dan dikeluarkan dari RADIUS.");
    }

    public function test(Router $router): RedirectResponse
    {
        $result = $this->routers->test($router);

        return $result['ok']
            ? back()->with('status', "Koneksi ke {$router->name} berhasil; resource diperbarui.")
            : back()->withErrors(['delete' => "Tes koneksi {$router->name} gagal: {$result['message']}"]);
    }

    public function sync(Router $router): RedirectResponse
    {
        try {
            $counts = $this->routers->syncFromRouter($router);
        } catch (IntegrationException $exception) {
            return back()->withErrors(['delete' => "Sinkron dari {$router->name} gagal: {$exception->getMessage()}"]);
        }

        return back()->with('status', "Dari {$router->name}: {$counts['profiles']} profil, {$counts['pools']} IP pool"
            .($counts['deactivated'] > 0 ? ", {$counts['deactivated']} profil dinonaktifkan karena tidak ada lagi di router" : '')
            .'. RADIUS disinkronkan ulang.');
    }

    public function radiusSync(RadiusProvisioner $provisioner, TenantContext $tenantContext): RedirectResponse
    {
        $counts = $provisioner->syncTenants((int) $tenantContext->id());

        return back()->with('status', "RADIUS disinkronkan: {$counts['routers']} router, {$counts['services']} layanan, {$counts['vouchers']} voucher.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Router $router): array
    {
        return [
            'router' => $router,
            'branches' => $this->locations->branches(),
            'areas' => $this->locations->areas(),
        ];
    }
}
