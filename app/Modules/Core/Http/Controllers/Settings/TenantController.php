<?php

namespace App\Modules\Core\Http\Controllers\Settings;

use App\Modules\Core\Http\Requests\TenantRequest;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\AuditTrail;
use App\Modules\Core\Services\RbacProvisioner;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Tenant management for Superadmin (docs/rbac.md R6). Tenants are a global
 * table, so no tenant scope applies here.
 */
class TenantController
{
    public function __construct(private AuditTrail $audit) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $tenants = Tenant::query()
            ->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('core::settings.tenants.index', ['tenants' => $tenants, 'search' => $search]);
    }

    public function create(): View
    {
        return view('core::settings.tenants.form', ['tenant' => new Tenant(['is_active' => true])]);
    }

    /**
     * Creates the tenant, its seven roles, and its first admin (Admin Cabang
     * without a branch, decision K7) in one transaction.
     */
    public function store(TenantRequest $request, RbacProvisioner $provisioner, TenantContext $tenantContext): RedirectResponse
    {
        $tenant = DB::transaction(function () use ($request, $provisioner, $tenantContext): Tenant {
            $tenant = Tenant::query()->create($request->tenantAttributes());
            $this->audit->created($tenant);

            $provisioner->provisionTenant($tenant->getKey());

            $tenantContext->run($tenant->getKey(), fn () => $tenantContext->withoutTenantScope(
                'Membuat admin pertama untuk tenant baru',
                function () use ($request, $tenant): void {
                    $admin = User::query()->create([
                        'tenant_id' => $tenant->getKey(),
                        'branch_id' => null,
                        'area_id' => null,
                        'name' => $request->validated('admin_name'),
                        'email' => $request->validated('admin_email'),
                        'password' => $request->validated('admin_password'),
                        'status' => 'active',
                        'is_active' => true,
                    ]);
                    $admin->assignRole(SystemRole::AdminCabang->value);

                    $this->audit->created($admin, ['roles' => [SystemRole::AdminCabang->value]]);
                },
            ));

            return $tenant;
        });

        return redirect()->route('settings.tenants.index')->with('status', "Tenant {$tenant->name} dibuat beserta akun admin pertamanya.");
    }

    public function edit(Tenant $tenant): View
    {
        return view('core::settings.tenants.form', ['tenant' => $tenant]);
    }

    public function update(TenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->audit->saveChanges($tenant, $request->tenantAttributes());

        return redirect()->route('settings.tenants.index')->with('status', "Tenant {$tenant->name} diperbarui.");
    }

    /**
     * Soft delete. Users of the tenant can no longer sign in (decision K3).
     */
    public function destroy(Tenant $tenant): RedirectResponse
    {
        $tenant->delete();
        $this->audit->deleted($tenant);

        return redirect()->route('settings.tenants.index')->with('status', "Tenant {$tenant->name} dihapus.");
    }
}
