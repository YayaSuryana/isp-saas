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
 * Session login for the web panel. The forms are core::auth.login (GET
 * /login) and core::auth.teknisi-login (GET /teknisi/login); both post here.
 * A technician lands on the taskboard (S4.7), everyone else on the
 * dashboard.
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

        $home = self::home($request->user());

        // A technician only goes back to a page of the field screens; an
        // admin page remembered before login (e.g. /dashboard) is dropped.
        if ($home === route('teknisi.index') && ! str_starts_with((string) $request->session()->get('url.intended'), route('teknisi.index'))) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended($home);
    }

    public static function home(?Authenticatable $user): string
    {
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
