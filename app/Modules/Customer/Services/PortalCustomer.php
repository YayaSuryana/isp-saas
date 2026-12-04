<?php

namespace App\Modules\Customer\Services;

use App\Modules\Billing\Services\PackageDirectory;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerAccount;
use App\Modules\Customer\Models\InternetService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;

/**
 * The customer behind the portal session, for every module's portal
 * screens. Other modules limit their queries to id(); nothing here reads
 * another customer.
 */
class PortalCustomer
{
    private ?Customer $customer = null;

    public function __construct(private PackageDirectory $packages) {}

    /**
     * @throws AuthenticationException when no customer is logged in
     */
    public function id(): int
    {
        $account = Auth::guard('customer')->user();

        if (! $account instanceof CustomerAccount) {
            throw new AuthenticationException(guards: ['customer']);
        }

        return $account->customer_id;
    }

    /**
     * The customer when it may still use the portal: not deleted, not
     * terminated.
     */
    public function active(): ?Customer
    {
        $customer = $this->customer ??= Customer::query()->find($this->id());

        return $customer !== null && $customer->status !== CustomerStatus::Terminated->value ? $customer : null;
    }

    /**
     * @return array{name: string, code: string, email: ?string, phone: ?string, address: ?string}
     */
    public function profile(): array
    {
        $customer = $this->active() ?? throw new AuthenticationException(guards: ['customer']);

        return ['name' => $customer->name, 'code' => $customer->code, 'email' => $customer->email, 'phone' => $customer->phone, 'address' => $customer->address];
    }

    /**
     * Services still in place (not terminated), oldest first.
     *
     * @return list<PortalService>
     */
    public function services(): array
    {
        $services = InternetService::query()
            ->where('customer_id', $this->id())
            ->where('status', '!=', CustomerStatus::Terminated->value)
            ->orderBy('id')
            ->get(['id', 'code', 'billing_package_id', 'status', 'service_type', 'static_ip']);
        $names = $this->packages->names($services->pluck('billing_package_id')->map(fn ($id): int => (int) $id)->unique()->values()->all());

        return $services->map(fn (InternetService $service): PortalService => new PortalService(
            $service->id, $service->code, $names[$service->billing_package_id] ?? null,
            CustomerStatus::from($service->status), $service->service_type, $service->static_ip,
        ))->all();
    }

    /**
     * Package name per service id of this customer, for invoice lines.
     *
     * @return array<int, string>
     */
    public function packageNames(): array
    {
        return collect($this->services())->mapWithKeys(fn (PortalService $service): array => [$service->id => $service->packageName ?? $service->code])->all();
    }
}
