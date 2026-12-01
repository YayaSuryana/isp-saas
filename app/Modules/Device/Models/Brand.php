<?php

namespace App\Modules\Device\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Device\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'name'])]
#[UseFactory(BrandFactory::class)]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
