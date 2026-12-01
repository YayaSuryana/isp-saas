<?php

namespace App\Modules\Core\Http\Controllers\Auth;

use App\Modules\Core\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Session login for the web panel. The login form and layout follow in S2.4.
 */
class SessionController
{
    public function store(LoginRequest $request): RedirectResponse|Response
    {
        $request->authenticate();
        $request->session()->regenerate();

        return $request->wantsJson() ? response()->noContent() : redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse|Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->wantsJson() ? response()->noContent() : redirect('/');
    }
}
