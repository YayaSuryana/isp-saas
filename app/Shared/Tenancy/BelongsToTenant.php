<?php

namespace App\Shared\Tenancy;

use App\Shared\Tenancy\Exceptions\MissingTenantContextException;
use App\Shared\Tenancy\Exceptions\TenantMismatchException;
use Illuminate\Database\Eloquent\Model;

/**
 * Limits a model to the active tenant (TenantContext).
 *
 * - Queries are filtered on tenant_id and fail without an active tenant.
 * - New rows get the active tenant_id; another tenant's id is rejected.
 * - Updating or deleting a row of another tenant is rejected.
 *
 * Without an active tenant (seeders, factories, console), a row may still be
 * created when tenant_id is given explicitly.
 *
 * Models whose tenant_id is filled by a database trigger (radacct and
 * radpostauth, written by FreeRADIUS) override tenantIdFilledByDatabase().
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            static::assignTenantOnCreate($model);
        });

        static::updating(function (Model $model): void {
            static::ensureRowBelongsToActiveTenant($model);
        });

        static::deleting(function (Model $model): void {
            static::ensureRowBelongsToActiveTenant($model);
        });
    }

    protected static function assignTenantOnCreate(Model $model): void
    {
        $context = app(TenantContext::class);
        $tenantId = $model->getAttribute('tenant_id');

        if ($tenantId === null) {
            if ($model->tenantIdFilledByDatabase()) {
                return;
            }

            if (! $context->has()) {
                throw MissingTenantContextException::forWrite($model);
            }

            $model->setAttribute('tenant_id', $context->id());

            return;
        }

        if ($context->has() && ! $context->isBypassed() && (int) $tenantId !== $context->id()) {
            throw TenantMismatchException::forModel($model);
        }
    }

    public function tenantIdFilledByDatabase(): bool
    {
        return false;
    }

    protected static function ensureRowBelongsToActiveTenant(Model $model): void
    {
        $context = app(TenantContext::class);

        if (! $context->has() || $context->isBypassed()) {
            return;
        }

        $originalTenantId = $model->getOriginal('tenant_id');
        $currentTenantId = $model->getAttribute('tenant_id');

        if ($originalTenantId === null || (int) $originalTenantId !== $context->id()
            || $currentTenantId === null || (int) $currentTenantId !== $context->id()) {
            throw TenantMismatchException::forModel($model);
        }
    }
}
