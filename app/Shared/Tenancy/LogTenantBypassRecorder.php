<?php

namespace App\Shared\Tenancy;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Fallback recorder that writes to the application log. The Core module
 * replaces it with a recorder that writes to audit_logs.
 */
class LogTenantBypassRecorder implements TenantBypassRecorder
{
    public function record(string $reason, ?int $activeTenantId): void
    {
        Log::info('tenant_scope_bypass', [
            'reason' => $reason,
            'tenant_id' => $activeTenantId,
            'user_id' => Auth::id(),
        ]);
    }
}
