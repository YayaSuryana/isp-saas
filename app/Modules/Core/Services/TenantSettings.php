<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Setting;
use App\Shared\Tenancy\TenantContext;

/**
 * Reads a tenant's key-value settings (Settings → Parameter) with a default
 * when the key is not set.
 */
class TenantSettings
{
    public function __construct(private TenantContext $tenantContext) {}

    public function get(int $tenantId, string $group, string $key, string $default): string
    {
        $value = $this->tenantContext->run($tenantId, fn () => Setting::query()
            ->where('group', $group)
            ->where('key', $key)
            ->value('value'));

        return $value === null || $value === '' ? $default : (string) $value;
    }
}
