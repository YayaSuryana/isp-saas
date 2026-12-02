<?php

namespace App\Modules\Network\Models;

use App\Modules\Network\Services\RadiusProvisioner;
use App\Shared\Tenancy\BelongsToBranch;
use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Network\RouterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable(['tenant_id', 'branch_id', 'area_id', 'name', 'ip_address', 'api_port', 'api_user', 'api_password', 'status', 'last_sync_at', 'last_ping_at', 'stats'])]
#[Hidden(['api_password'])]
#[UseFactory(RouterFactory::class)]
class Router extends Model
{
    /** @use HasFactory<RouterFactory> */
    use BelongsToBranch, BelongsToTenant, HasFactory, SoftDeletes;

    /**
     * Keeps the router registered as a RADIUS client in nas (S3.4).
     */
    protected static function booted(): void
    {
        $sync = fn (self $router) => DB::afterCommit(fn () => app(RadiusProvisioner::class)->syncRouter($router));

        static::saved($sync);
        static::deleted($sync);
        static::restored($sync);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_port' => 'integer',
            'api_password' => 'encrypted',
            'last_sync_at' => 'datetime',
            'last_ping_at' => 'datetime',
            'stats' => 'array',
        ];
    }

    /**
     * @return HasMany<RouterProfile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(RouterProfile::class);
    }

    /**
     * @return HasMany<IpPool, $this>
     */
    public function ipPools(): HasMany
    {
        return $this->hasMany(IpPool::class);
    }

    /**
     * @return HasOne<Nas, $this>
     */
    public function nas(): HasOne
    {
        return $this->hasOne(Nas::class);
    }
}
