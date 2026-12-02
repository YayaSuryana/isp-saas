<?php

namespace App\Modules\Customer\Models;

use App\Modules\Customer\Services\CustomerStatus;
use App\Modules\Customer\Services\CustomerStatusResolver;
use App\Modules\Customer\Services\InternetServiceChanged;
use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Customer\InternetServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'code', 'customer_id', 'router_id', 'profile_id', 'billing_package_id', 'service_type', 'username', 'password', 'static_ip', 'mac_address', 'billing_cycle', 'status', 'installed_at'])]
#[Hidden(['password'])]
#[UseFactory(InternetServiceFactory::class)]
class InternetService extends Model
{
    /** @use HasFactory<InternetServiceFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Every change reaches RADIUS through InternetServiceChanged (S3.4).
     */
    protected static function booted(): void
    {
        $refreshCustomer = fn (self $service) => app(CustomerStatusResolver::class)->refresh($service->customer_id);
        static::saved($refreshCustomer);
        static::deleted($refreshCustomer);

        static::created(fn (self $service) => InternetServiceChanged::dispatch(
            $service->tenant_id, $service->id, $service->router_id, $service->username, CustomerStatus::from($service->status), null,
        ));

        static::updated(function (self $service): void {
            if (! $service->wasChanged(['username', 'password', 'status', 'static_ip', 'router_id', 'profile_id'])) {
                return;
            }

            $previousUsername = $service->getOriginal('username');

            InternetServiceChanged::dispatch(
                $service->tenant_id, $service->id, (int) $service->getOriginal('router_id'), $service->username,
                CustomerStatus::from($service->status), CustomerStatus::from($service->getOriginal('status')),
                $previousUsername !== $service->username ? $previousUsername : null,
            );
        });

        static::deleted(fn (self $service) => InternetServiceChanged::dispatch(
            $service->tenant_id, $service->id, $service->router_id, $service->username, null, CustomerStatus::from($service->status), deleted: true,
        ));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'installed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
