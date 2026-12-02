<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Modules\Billing\Services\PackageDirectory;
use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Customer\Http\Requests\InternetServiceRequest;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Customer\Services\CustomerActionException;
use App\Modules\Customer\Services\InternetServiceManager;
use App\Modules\Customer\Services\InternetServiceStatus;
use App\Modules\Network\Services\RouterDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Internet services of one customer: create, change, activate after
 * installation, isolate/restore (billing.isolate), terminate.
 */
class InternetServiceController
{
    public function __construct(private InternetServiceManager $services) {}

    public function create(Customer $customer, TenantContext $tenantContext, TenantDirectory $tenants): View
    {
        $tenantName = (string) $tenants->name((int) $tenantContext->id());

        return view('customer::services.form', [
            ...$this->formData($customer, new InternetService),
            'suggestedUsername' => $this->services->suggestUsername($tenantName),
            'suggestedPassword' => Str::lower(Str::random(8)),
        ]);
    }

    public function store(InternetServiceRequest $request, Customer $customer): RedirectResponse
    {
        $internetService = $this->services->create($customer, $request->serviceAttributes());

        return redirect()->route('customers.show', $customer)->with('status', "Layanan {$internetService->code} ({$internetService->username}) dibuat dengan status Menunggu. Aktifkan setelah terpasang.");
    }

    public function edit(Customer $customer, InternetService $internetService): View
    {
        return view('customer::services.form', $this->formData($customer, $internetService));
    }

    public function update(InternetServiceRequest $request, Customer $customer, InternetService $internetService): RedirectResponse
    {
        $this->services->update($internetService, $request->serviceAttributes());

        return redirect()->route('customers.show', $customer)->with('status', "Layanan {$internetService->code} diperbarui.");
    }

    public function activate(Customer $customer, InternetService $internetService): RedirectResponse
    {
        return $this->act($customer, fn () => $this->services->activate($internetService), "Layanan {$internetService->code} aktif; pelanggan bisa login PPPoE.");
    }

    public function terminate(Customer $customer, InternetService $internetService): RedirectResponse
    {
        return $this->act($customer, fn () => $this->services->terminate($internetService), "Layanan {$internetService->code} dihentikan dan diputus dari RADIUS.");
    }

    public function isolate(Customer $customer, InternetService $internetService, InternetServiceStatus $status): RedirectResponse
    {
        return $this->act($customer, function () use ($status, $internetService): void {
            if (! $status->isolate($internetService->id, 'Isolir manual')) {
                throw new CustomerActionException("Layanan {$internetService->code} tidak aktif, jadi tidak bisa diisolir.");
            }
        }, "Layanan {$internetService->code} diisolir; sesinya diputus agar tersambung ulang dengan profil isolir.");
    }

    public function restore(Customer $customer, InternetService $internetService, InternetServiceStatus $status): RedirectResponse
    {
        return $this->act($customer, function () use ($status, $internetService): void {
            if (! $status->restore($internetService->id, 'Buka isolir manual')) {
                throw new CustomerActionException("Layanan {$internetService->code} tidak sedang diisolir.");
            }
        }, "Isolir layanan {$internetService->code} dibuka.");
    }

    /**
     * @param  callable(): void  $action
     */
    private function act(Customer $customer, callable $action, string $message): RedirectResponse
    {
        try {
            $action();
        } catch (CustomerActionException $exception) {
            return back()->withErrors(['delete' => $exception->getMessage()]);
        }

        return redirect()->route('customers.show', $customer)->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Customer $customer, InternetService $internetService): array
    {
        $routers = app(RouterDirectory::class);

        return [
            'customer' => $customer,
            'service' => $internetService,
            'routers' => array_values(array_filter($routers->routers(), fn (array $router) => $router['branchId'] === $customer->branch_id)),
            'profiles' => $routers->profiles(),
            'packages' => app(PackageDirectory::class)->all(),
        ];
    }
}
