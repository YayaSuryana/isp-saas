<?php

namespace App\Modules\Wallet\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Wallet\HotspotProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'router_id', 'name', 'price', 'reseller_price', 'shared_users', 'rate_limit', 'validity_minutes'])]
#[UseFactory(HotspotProfileFactory::class)]
class HotspotProfile extends Model
{
    /** @use HasFactory<HotspotProfileFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'reseller_price' => 'decimal:2',
            'shared_users' => 'integer',
            'validity_minutes' => 'integer',
        ];
    }

    /**
     * @return HasMany<VoucherBatch, $this>
     */
    public function voucherBatches(): HasMany
    {
        return $this->hasMany(VoucherBatch::class);
    }
}
