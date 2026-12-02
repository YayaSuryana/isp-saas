<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;

/**
 * Decides whether a user may use the panel (decision K3, S2.5). Users of an
 * inactive, expired, or deleted tenant are refused; Superadmin is not, so
 * the platform can still fix the tenant.
 */
class TenantAccess
{
    /**
     * Message shown to the user, or null when access is allowed.
     */
    public function denialReason(User $user): ?string
    {
        if (! $user->is_active) {
            return 'Akun Anda dinonaktifkan. Hubungi admin ISP Anda.';
        }

        $tenant = Tenant::query()->find($user->tenant_id);

        if ($tenant?->isAccessible()) {
            return null;
        }

        if ($user->isSuperadmin()) {
            return null;
        }

        if ($tenant !== null && $tenant->is_active && $tenant->isExpired()) {
            return 'Masa langganan ISP Anda berakhir pada '.$tenant->expired_at->translatedFormat('j F Y').'. Hubungi pengelola platform.';
        }

        return 'Akun ISP Anda tidak aktif. Hubungi pengelola platform.';
    }
}
