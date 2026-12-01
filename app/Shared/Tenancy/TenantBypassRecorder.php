<?php

namespace App\Shared\Tenancy;

/**
 * Records every TenantContext::withoutTenantScope() call.
 */
interface TenantBypassRecorder
{
    public function record(string $reason, ?int $activeTenantId): void;
}
