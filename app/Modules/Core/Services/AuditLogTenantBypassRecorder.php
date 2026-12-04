<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\AuditLog;
use App\Shared\Tenancy\LogTenantBypassRecorder;
use App\Shared\Tenancy\TenantBypassRecorder;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Records tenant scope bypasses in audit_logs under the tenant of the user
 * who made them. Without a user (console, queue) it falls back to the log.
 */
class AuditLogTenantBypassRecorder implements TenantBypassRecorder
{
    public const ACTION = 'tenant_scope_bypass';

    public function __construct(private LogTenantBypassRecorder $fallback) {}

    public function record(string $reason, ?int $activeTenantId): void
    {
        $user = Auth::guard('web')->user();

        if ($user === null) {
            $this->fallback->record($reason, $activeTenantId);

            return;
        }

        $userTenantId = (int) $user->getAttribute('tenant_id');

        app(TenantContext::class)->run($userTenantId, fn () => AuditLog::create([
            'tenant_id' => $userTenantId,
            'user_id' => $user->getAuthIdentifier(),
            'action' => self::ACTION,
            'new_values' => ['reason' => $reason, 'active_tenant_id' => $activeTenantId],
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]));
    }
}
