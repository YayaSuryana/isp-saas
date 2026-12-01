<?php

namespace App\Modules\Core\Rbac;

use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * Uses the active tenant as the spatie team, so roles and permissions are
 * always checked against the same tenant the query scope uses.
 */
class TenantTeamResolver implements PermissionsTeamResolver
{
    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        if ($id instanceof Model) {
            $id = $id->getKey();
        }

        $context = app(TenantContext::class);

        if ($id === null) {
            $context->clear();

            return;
        }

        $context->set((int) $id);
    }

    public function getPermissionsTeamId(): int|string|null
    {
        return app(TenantContext::class)->id();
    }
}
