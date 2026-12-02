<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Modules\Billing\Services\PackageDirectory;
use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Customer\Http\Requests\CustomerRequest;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Services\CustomerActionException;
use App\Modules\Customer\Services\CustomerService;
use App\Modules\Customer\Services\CustomerStatistics;
use App\Modules\Customer\Services\CustomerStatus;
use App\Modules\Network\Services\RouterDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Customers menu (UI Customers session): list, detail with services,
 * create, change, delete. The branch scope of Customer limits a user tied
 * to a branch to that branch.
 */
class CustomerController
{
    public function __construct(
        private CustomerService $customers,
        private LocationDirectory $locations,
    ) {}

    public function index(Request $request, CustomerStatistics $statistics, PackageDirectory $packages): View
    {
        $search = trim((string) $request->query('q'));
        $status = CustomerStatus::tryFrom((string) $request->query('status'));
        $branchId = $request->integer('branch') ?: null;

        $customers = Customer::query()
            ->with('internetServices')
            ->when($status !== null, fn ($query) => $query->where('status', $status->value))
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('code', "%{$search}%")
                ->orWhereLike('phone', "%{$search}%")))
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        $packageIds = $customers->getCollection()->flatMap(fn (Customer $customer) => $customer->internetServices->pluck('billing_package_id'))->unique()->values()->all();

        return view('customer::customers.index', [
            'customers' => $customers,
            'counts' => $statistics->countByStatus(),
            'branches' => $this->locations->branches(),
            'areas' => collect($this->locations->areas())->pluck('name', 'id')->all(),
            'packageNames' => $packages->names($packageIds),
            'search' => $search,
            'status' => $status,
            'branchId' => $branchId,
        ]);
    }

    public function show(Customer $customer, PackageDirectory $packages, RouterDirectory $routers): View
    {
        $services = $customer->internetServices()->orderBy('code')->get();

        return view('customer::customers.show', [
            'customer' => $customer,
            'services' => $services,
            'branchName' => $this->locations->branches()[$customer->branch_id] ?? '–',
            'areaName' => $this->locations->areaName($customer->area_id) ?? '–',
            'packageNames' => $packages->names($services->pluck('billing_package_id')->unique()->values()->all()),
            'routerNames' => $routers->routerNames($services->pluck('router_id')->unique()->values()->all()),
            'profileNames' => $routers->profileNames($services->pluck('profile_id')->unique()->values()->all()),
        ]);
    }

    public function create(): View
    {
        return view('customer::customers.form', $this->formData(new Customer));
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = $this->customers->create($request->customerAttributes());

        return redirect()->route('customers.show', $customer)->with('status', "Pelanggan {$customer->name} ({$customer->code}) dibuat. Tambahkan layanannya.");
    }

    public function edit(Customer $customer): View
    {
        return view('customer::customers.form', $this->formData($customer));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->customers->update($customer, $request->customerAttributes());

        return redirect()->route('customers.show', $customer)->with('status', "Data {$customer->name} diperbarui.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        try {
            $this->customers->delete($customer);
        } catch (CustomerActionException $exception) {
            return back()->withErrors(['delete' => $exception->getMessage()]);
        }

        return redirect()->route('customers.index')->with('status', "Pelanggan {$customer->name} ({$customer->code}) dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Customer $customer): array
    {
        return [
            'customer' => $customer,
            'branches' => $this->locations->branches(),
            'areas' => $this->locations->areas(),
        ];
    }
}
