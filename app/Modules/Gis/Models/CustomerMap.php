<?php

namespace App\Modules\Gis\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Gis\CustomerMapFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'customer_id', 'odp_id', 'location'])]
#[UseFactory(CustomerMapFactory::class)]
class CustomerMap extends Model
{
    /** @use HasFactory<CustomerMapFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return BelongsTo<Odp, $this>
     */
    public function odp(): BelongsTo
    {
        return $this->belongsTo(Odp::class);
    }
}
