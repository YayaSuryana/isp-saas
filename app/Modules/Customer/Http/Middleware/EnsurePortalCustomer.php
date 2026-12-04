<?php

namespace App\Modules\Customer\Http\Middleware;

use App\Modules\Customer\Services\PortalCustomer;
use App\Modules\Customer\Services\PortalLogin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "portal", after auth:customer. A customer that was terminated or
 * deleted, or whose ISP lost access, is logged out on the next request.
 */
class EnsurePortalCustomer
{
    public function __construct(
        private PortalCustomer $customer,
        private PortalLogin $login,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $reason = $this->customer->active() === null ? 'Akun portal Anda tidak aktif. Hubungi ISP Anda.' : $this->login->denialReason();

        if ($reason === null) {
            return $next($request);
        }

        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $reason]);
    }
}
