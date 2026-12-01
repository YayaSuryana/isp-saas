<?php

namespace App\Modules\Customer\Models;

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
