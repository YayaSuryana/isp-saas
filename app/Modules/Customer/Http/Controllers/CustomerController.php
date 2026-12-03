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
use App\Modules\Gis\Services\CustomerLocations;
use App\Modules\Gis\Services\GisMap;
use App\Modules\Gis\Services\OdpSearch;
use App\Modules\Gis\Services\OdpUnavailableException;
use App\Modules\Network\Services\RouterDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        private CustomerLocations $customerLocations,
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
            'location' => $this->customerLocations->of($customer->id),
        ]);
    }

    public function create(): View
    {
        return view('customer::customers.form', $this->formData(new Customer));
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        try {
            $customer = DB::transaction(function () use ($request): Customer {
                $customer = $this->customers->create($request->customerAttributes());
                $this->saveLocation($request, $customer);

                return $customer;
            });
        } catch (OdpUnavailableException $exception) {
            return back()->withInput()->withErrors(['odp_id' => $exception->getMessage()]);
        }

        return redirect()->route('customers.show', $customer)->with('status', "Pelanggan {$customer->name} ({$customer->code}) dibuat. Tambahkan layanannya.");
    }

    public function edit(Customer $customer): View
    {
        return view('customer::customers.form', $this->formData($customer));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $customer): void {
                $this->customers->update($customer, $request->customerAttributes());
                $this->saveLocation($request, $customer);
            });
        } catch (OdpUnavailableException $exception) {
            return back()->withInput()->withErrors(['odp_id' => $exception->getMessage()]);
        }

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

    private function saveLocation(CustomerRequest $request, Customer $customer): void
    {
        $location = $request->location();

        if ($location === null) {
            return;
        }

        if ($location['latitude'] === null) {
            $this->customerLocations->clear($customer->id);

            return;
        }

        $this->customerLocations->assign($customer->id, $location['latitude'], $location['longitude'], $location['odpId']);
    }

    /**
     * The location section is filled from old input after a failed
     * submit, else from the saved location; the nearest ODP list is
     * rendered here so it shows without JavaScript too.
     *
     * @return array<string, mixed>
     */
    private function formData(Customer $customer): array
    {
        $data = [
            'customer' => $customer,
            'branches' => $this->locations->branches(),
            'areas' => $this->locations->areas(),
        ];

        if (! auth()->user()->can('gis.view')) {
            return $data;
        }

        $saved = $customer->exists ? $this->customerLocations->of($customer->id) : null;
        $latitude = old('latitude', $saved['latitude'] ?? null);
        $longitude = old('longitude', $saved['longitude'] ?? null);
        $odpId = old('location_section') !== null ? (old('odp_id') === null || old('odp_id') === '' ? 0 : (int) old('odp_id')) : ($saved === null ? null : ($saved['odpId'] ?? 0));
        $point = is_numeric($latitude) && is_numeric($longitude) && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180;
        $search = app(OdpSearch::class);

        return [...$data, 'gis' => [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'selected' => $odpId,
            'current' => $saved['odpId'] ?? null,
            'radius' => $search->radius(),
            'results' => $point ? $search->nearest((float) $latitude, (float) $longitude, exceptCustomerId: $customer->id, keepOdpId: $saved['odpId'] ?? null) : null,
            'extent' => app(GisMap::class)->extent(),
        ]];
    }
}
