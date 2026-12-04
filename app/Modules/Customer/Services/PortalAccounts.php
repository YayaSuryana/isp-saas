<?php

namespace App\Modules\Customer\Services;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerAccount;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Collection;

/**
 * Finds portal accounts by what a customer types at /login: the email on
 * record or the customer ID (CUST-xxxxx). Nothing tells which ISP the
 * customer belongs to yet, so the lookup reads every tenant; the bypass is
 * recorded like any other.
 */
class PortalAccounts
{
    public function __construct(private TenantContext $tenantContext) {}

    /**
     * Accounts of customers that may use the portal: not deleted, not
     * terminated.
     *
     * @return Collection<int, CustomerAccount>
     */
    public function matching(string $identifier): Collection
    {
        if (trim($identifier) === '') {
            return new Collection;
        }

        return $this->tenantContext->withoutTenantScope('Login portal pelanggan: mencari akun dari email atau ID pelanggan', fn () => CustomerAccount::query()
            ->whereHas('customer', fn ($customer) => $this->identifiedBy($customer, $identifier))
            ->get());
    }

    /**
     * Accounts for a reset or first activation: a customer without an
     * account yet gets one (no password) so the link has something to set.
     *
     * @return Collection<int, CustomerAccount>
     */
    public function forReset(string $identifier): Collection
    {
        if (trim($identifier) === '') {
            return new Collection;
        }

        $customers = $this->tenantContext->withoutTenantScope('Reset kata sandi portal: mencari pelanggan dari email atau ID pelanggan', fn () => $this->identifiedBy(Customer::query(), $identifier)
            ->get(['id', 'tenant_id', 'name', 'email', 'phone']));

        return $customers->map(fn (Customer $customer): CustomerAccount => $this->tenantContext->run($customer->tenant_id, function () use ($customer): CustomerAccount {
            $account = CustomerAccount::query()->firstOrCreate(['customer_id' => $customer->id], ['tenant_id' => $customer->tenant_id]);

            return $account->setRelation('customer', $customer);
        }))->values();
    }

    /**
     * @template TBuilder of \Illuminate\Database\Eloquent\Builder
     *
     * @param  TBuilder  $customers
     * @return TBuilder
     */
    private function identifiedBy($customers, string $identifier)
    {
        $identifier = trim($identifier);

        return $customers
            ->where('status', '!=', CustomerStatus::Terminated->value)
            ->where(fn ($match) => $match
                ->whereRaw('lower(email) = ?', [mb_strtolower($identifier)])
                ->orWhereRaw('upper(code) = ?', [mb_strtoupper($identifier)]));
    }
}
