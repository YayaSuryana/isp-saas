<?php

namespace App\Modules\Customer\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * PPPoE internet services of a customer. Every change reaches RADIUS
 * through InternetServiceChanged (S3.4); the customer's status follows
 * (CustomerStatusResolver). Isolation and restoration stay in
 * InternetServiceStatus.
 */
class InternetServiceManager
{
    public function __construct(
        private TenantContext $tenantContext,
        private AuditTrail $audit,
    ) {}

    /**
     * New services start pending (not installed): not in RADIUS yet.
     *
     * @param  array{router_id: int, profile_id: int, billing_package_id: int, username: string, password: string, static_ip: ?string}  $attributes
     */
    public function create(Customer $customer, array $attributes): InternetService
    {
        return DB::transaction(function () use ($customer, $attributes): InternetService {
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ['service-code:'.$this->tenantContext->id()]);

            $service = InternetService::query()->create([
                ...$attributes,
                'customer_id' => $customer->id,
                'code' => $this->nextCode(),
                'service_type' => 'pppoe',
                'billing_cycle' => 'monthly',
                'status' => CustomerStatus::Pending->value,
            ]);
            $this->audit->created($service);

            return $service;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(InternetService $service, array $attributes): void
    {
        if (($attributes['password'] ?? '') === '') {
            unset($attributes['password']);
        }

        $this->audit->saveChanges($service, $attributes);
    }

    /**
     * Installed: pending → active, RADIUS accepts the login from now on.
     *
     * @throws CustomerActionException
     */
    public function activate(InternetService $service): void
    {
        $this->transition($service, [CustomerStatus::Pending], CustomerStatus::Active, ['installed_at' => now()]);
    }

    /**
     * Stops the service for good: removed from RADIUS, session cut.
     *
     * @throws CustomerActionException
     */
    public function terminate(InternetService $service): void
    {
        $this->transition($service, [CustomerStatus::Pending, CustomerStatus::Active, CustomerStatus::Isolated], CustomerStatus::Terminated);
    }

    /**
     * Suggested username: tenant prefix + next service number (decision
     * CUS-C), skipping names already taken anywhere.
     */
    public function suggestUsername(string $tenantName): string
    {
        $words = preg_split('/\s+/', trim($tenantName)) ?: [];
        $prefix = substr(preg_replace('/[^a-z]/', '', Str::lower(Str::ascii((string) end($words)))) ?: 'pl', 0, 3);
        $number = $this->lastCodeNumber() + 1;

        do {
            $username = sprintf('%s%05d', $prefix, $number++);
        } while (DB::table('internet_services')->where('username', $username)->exists());

        return $username;
    }

    /**
     * @param  list<CustomerStatus>  $from
     * @param  array<string, mixed>  $extra
     *
     * @throws CustomerActionException
     */
    private function transition(InternetService $service, array $from, CustomerStatus $to, array $extra = []): void
    {
        if (! in_array(CustomerStatus::from($service->status), $from, true)) {
            throw new CustomerActionException("Layanan {$service->code} berstatus ".CustomerStatus::from($service->status)->label().', tidak bisa menjadi '.$to->label().'.');
        }

        $this->audit->saveChanges($service, ['status' => $to->value, ...$extra]);
    }

    /**
     * Runs under the advisory lock of create().
     */
    private function nextCode(): string
    {
        return sprintf('SV-%05d', $this->lastCodeNumber() + 1);
    }

    private function lastCodeNumber(): int
    {
        return (int) DB::table('internet_services')
            ->where('tenant_id', $this->tenantContext->id())
            ->where('code', '~', '^SV-[0-9]+$')
            ->max(DB::raw('substring(code from 4)::int'));
    }
}
