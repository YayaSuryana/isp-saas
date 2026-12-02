<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Tenant;

/**
 * Tenant ids for console jobs that work tenant by tenant (e.g.
 * wallet:reconcile), so they can use TenantContext::run() instead of
 * bypassing the tenant scope. Includes inactive tenants; soft-deleted
 * tenants are left out.
 */
class TenantDirectory
{
    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return Tenant::query()->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public function exists(int $tenantId): bool
    {
        return Tenant::query()->whereKey($tenantId)->exists();
    }

    public function name(int $tenantId): ?string
    {
        return Tenant::query()->whereKey($tenantId)->value('name');
    }
}
