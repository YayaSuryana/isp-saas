<?php

namespace App\Modules\Core\Http\Controllers\Auth;

use App\Modules\Core\Http\Requests\LoginRequest;
use App\Modules\Core\Services\UserDirectory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Session login for the web panel and the customer portal. The forms are
 * core::auth.login (GET /login) and core::auth.teknisi-login (GET
 * /teknisi/login); both post here. A technician lands on the taskboard
 * (S4.7), a customer on the portal (PRT-A), everyone else on the dashboard.
 */
class SessionController
{
    public function store(LoginRequest $request): RedirectResponse|Response
    {
        $request->authenticate();
        $request->session()->regenerate();

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        $home = self::home($request->user() ?? $request->user('customer'));

        // Technicians and customers only go back to a page of their own
        // screens; staff never land on a portal page remembered before login.
        $intended = (string) $request->session()->get('url.intended');
        $ownArea = match ($home) {
            route('teknisi.index'), route('portal.home') => str_starts_with($intended, $home),
            default => ! str_starts_with($intended, route('portal.home')),
        };

        if (! $ownArea) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended($home);
    }

    public static function home(?Authenticatable $user): string
    {
        if ($user !== null && $user === Auth::guard('customer')->user()) {
            return route('portal.home');
        }

        return $user !== null && app(UserDirectory::class)->isTechnician($user) ? route('teknisi.index') : route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse|Response
    {
        $technician = $request->user() !== null && app(UserDirectory::class)->isTechnician($request->user());

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->wantsJson() ? response()->noContent() : redirect()->route($technician ? 'teknisi.login' : 'login');
    }
}
