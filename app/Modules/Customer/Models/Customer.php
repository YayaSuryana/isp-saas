<?php

namespace App\Modules\Customer\Models;

use App\Shared\Tenancy\BelongsToBranch;
use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Customer\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'code', 'branch_id', 'area_id', 'name', 'email', 'phone', 'address', 'identity_type', 'identity_number', 'status'])]
#[UseFactory(CustomerFactory::class)]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use BelongsToBranch, BelongsToTenant, HasFactory, SoftDeletes;

    /**
     * @return HasMany<InternetService, $this>
     */
    public function internetServices(): HasMany
    {
        return $this->hasMany(InternetService::class);
    }
}
