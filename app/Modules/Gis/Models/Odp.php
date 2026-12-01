<?php

namespace App\Modules\Gis\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Gis\OdpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'odc_id', 'code', 'name', 'total_ports', 'location'])]
#[UseFactory(OdpFactory::class)]
class Odp extends Model
{
    /** @use HasFactory<OdpFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_ports' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Odc, $this>
     */
    public function odc(): BelongsTo
    {
        return $this->belongsTo(Odc::class);
    }

    /**
     * @return HasMany<CustomerMap, $this>
     */
    public function customerMaps(): HasMany
    {
        return $this->hasMany(CustomerMap::class);
    }
}
