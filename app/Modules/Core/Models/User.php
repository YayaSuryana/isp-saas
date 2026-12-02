<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Rbac\SystemRole;
use App\Shared\Tenancy\BelongsToBranch;
use App\Shared\Tenancy\BelongsToTenant;
use App\Shared\Tenancy\TenantContext;
use Database\Factories\Core\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['tenant_id', 'branch_id', 'area_id', 'name', 'email', 'phone', 'avatar', 'address', 'status', 'is_active', 'email_verified_at', 'password', 'last_login_at', 'last_login_ip'])]
#[Hidden(['password', 'remember_token'])]
#[UseFactory(UserFactory::class)]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToBranch, BelongsToTenant, HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Superadmin is a global role assigned under the user's home tenant, so
     * the check runs as that tenant whatever tenant is active.
     */
    public function isSuperadmin(): bool
    {
        return app(TenantContext::class)->run((int) $this->tenant_id, function (): bool {
            $this->unsetRelation('roles');

            return $this->hasRole(SystemRole::Superadmin->value);
        });
    }
}
