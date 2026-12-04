<?php

namespace App\Modules\Customer\Http\Controllers\Portal;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Customer\Http\Requests\PortalPasswordRequest;
use App\Modules\Customer\Services\PortalCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Akun: profile on record (read only; changes go through the ISP), portal
 * password, and logout.
 */
class AccountController
{
    public const PASSWORD_CHANGED = 'portal_password_changed';

    public function show(PortalCustomer $customer): View
    {
        return view('customer::portal.account', ['profile' => $customer->profile()]);
    }

    public function updatePassword(PortalPasswordRequest $request, AuditTrail $auditTrail): RedirectResponse
    {
        $account = $request->user('customer');

        if (! Hash::check((string) $request->string('current_password'), (string) $account->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini salah.']);
        }

        // A new remember token ends "ingat saya" on other devices.
        $account->forceFill(['password' => (string) $request->string('password'), 'remember_token' => Str::random(60)])->save();
        $auditTrail->action($account, self::PASSWORD_CHANGED);

        return back()->with('status', 'Kata sandi portal diganti.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
