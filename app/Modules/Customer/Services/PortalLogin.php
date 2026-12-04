<?php

namespace App\Modules\Customer\Services;

use App\Modules\Core\Services\TenantAccess;
use App\Modules\Customer\Models\CustomerAccount;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Request;
use SensitiveParameter;

/**
 * Customer side of the shared /login (decision PRT-A). Core tries staff
 * first and calls this when no staff account matched. Every candidate
 * account is checked against the password, so the same customer ID at two
 * ISPs still logs in when only one password matches.
 */
class PortalLogin
{
    private const DUMMY_HASH = '$2y$12$Q0lKa1N0X3BvcnRhbF9kdeY2hXk3Yq0d1o5o3e7O7Hc0vYV5wq6Ga';

    public function __construct(
        private PortalAccounts $accounts,
        private TenantAccess $tenantAccess,
        private TenantContext $tenantContext,
    ) {}

    public function attempt(string $identifier, #[SensitiveParameter] string $password, bool $remember = false): PortalLoginOutcome
    {
        $candidates = $this->accounts->matching($identifier)->filter(fn (CustomerAccount $account): bool => $account->password !== null);
        $matches = $candidates->filter(fn (CustomerAccount $account): bool => Hash::check($password, $account->password))->values();

        if ($candidates->isEmpty()) {
            // Same work as a wrong password, so timing does not tell whether the account exists.
            Hash::check($password, self::DUMMY_HASH);
        }

        if ($matches->isEmpty()) {
            return PortalLoginOutcome::Failed;
        }

        if ($matches->count() > 1) {
            return PortalLoginOutcome::Ambiguous;
        }

        $account = $matches->first();
        Auth::guard('customer')->login($account, $remember);
        $this->tenantContext->run($account->tenant_id, fn () => $account->forceFill(['last_login_at' => now(), 'last_login_ip' => Request::ip()])->saveQuietly());

        return PortalLoginOutcome::LoggedIn;
    }

    /**
     * Why the logged-in customer may not use the portal, or null.
     */
    public function denialReason(): ?string
    {
        $account = Auth::guard('customer')->user();

        return $account === null ? null : $this->tenantAccess->customerDenialReason((int) $account->getAttribute('tenant_id'));
    }
}
