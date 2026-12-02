<?php

namespace App\Modules\Customer\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Core\Services\PlanResource;
use App\Modules\Core\Services\TenantPlanLimits;
use App\Modules\Customer\Models\Customer;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Creates, changes, and deletes customers of the active tenant.
 *
 * New customers count against max_customers (TenantPlanLimits; customers
 * that are terminated or deleted do not count, decision CUS-B). The code
 * CUST-00001 is numbered per tenant inside the same lock on the tenant row.
 */
class CustomerService
{
    public function __construct(
        private TenantPlanLimits $limits,
        private TenantContext $tenantContext,
        private AuditTrail $audit,
    ) {}

    /**
     * @param  array{branch_id: int, area_id: int, name: string, phone: ?string, email: ?string, address: ?string, identity_type: ?string, identity_number: ?string}  $attributes
     */
    public function create(array $attributes): Customer
    {
        return $this->limits->createWithinLimit(
            PlanResource::Customers,
            fn (): int => $this->countingCustomers(),
            function () use ($attributes): Customer {
                $customer = Customer::query()->create([
                    ...$attributes,
                    'code' => $this->nextCode(),
                    'status' => CustomerStatus::Pending->value,
                ]);
                $this->audit->created($customer);

                return $customer;
            },
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Customer $customer, array $attributes): void
    {
        $this->audit->saveChanges($customer, $attributes);
    }

    /**
     * Soft delete, only when no service is still running (decision CUS-D).
     *
     * @throws CustomerActionException
     */
    public function delete(Customer $customer): void
    {
        $running = $customer->internetServices()->where('status', '!=', CustomerStatus::Terminated->value)->count();

        if ($running > 0) {
            throw new CustomerActionException("{$customer->name} masih punya {$running} layanan yang belum berhenti. Hentikan layanannya dulu.");
        }

        $customer->delete();
        $this->audit->deleted($customer);
    }

    /**
     * Tenant-wide, whatever the user's branch: the plan limit is per tenant.
     */
    private function countingCustomers(): int
    {
        return DB::table('customers')
            ->where('tenant_id', $this->tenantContext->id())
            ->whereNull('deleted_at')
            ->where('status', '!=', CustomerStatus::Terminated->value)
            ->count();
    }

    /**
     * Runs while TenantPlanLimits holds the tenant row lock. Deleted
     * customers keep their code, so numbers are never reused.
     */
    private function nextCode(): string
    {
        $last = DB::table('customers')
            ->where('tenant_id', $this->tenantContext->id())
            ->where('code', '~', '^CUST-[0-9]+$')
            ->max(DB::raw('substring(code from 6)::int'));

        return sprintf('CUST-%05d', ((int) $last) + 1);
    }
}
