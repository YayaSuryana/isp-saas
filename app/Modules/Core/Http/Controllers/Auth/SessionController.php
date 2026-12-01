<?php

namespace App\Modules\Core\Http\Controllers\Auth;

use App\Modules\Core\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Session login for the web panel. The form is core::auth.login (GET /login).
 */
class SessionController
{
    public function store(LoginRequest $request): RedirectResponse|Response
    {
        $request->authenticate();
        $request->session()->regenerate();

        return $request->wantsJson() ? response()->noContent() : redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse|Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->wantsJson() ? response()->noContent() : redirect()->route('login');
    }
}
