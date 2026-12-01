<?php

namespace App\Modules\Gis\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Gis\OdcFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'code', 'name', 'total_ports', 'location'])]
#[UseFactory(OdcFactory::class)]
class Odc extends Model
{
    /** @use HasFactory<OdcFactory> */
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
     * @return HasMany<Odp, $this>
     */
    public function odps(): HasMany
    {
        return $this->hasMany(Odp::class);
    }
}
