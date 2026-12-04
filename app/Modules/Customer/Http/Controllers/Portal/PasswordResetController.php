<?php

namespace App\Modules\Customer\Http\Controllers\Portal;

use App\Modules\Customer\Http\Requests\PortalPasswordRequest;
use App\Modules\Customer\Services\PortalPasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Lupa kata sandi" and first activation of the portal (decision PRT-C).
 * The answer never tells whether an account matched.
 */
class PasswordResetController
{
    public const SENT = 'Bila data cocok dengan pelanggan kami, tautan untuk mengatur kata sandi sudah dikirim ke email atau WhatsApp yang terdaftar. Tautan berlaku 60 menit.';

    public function create(): View
    {
        return view('customer::portal.forgot-password');
    }

    public function store(Request $request, PortalPasswordReset $reset): RedirectResponse
    {
        $request->validate(
            ['identifier' => ['required', 'string', 'max:255']],
            ['identifier.required' => 'Email atau ID pelanggan wajib diisi.'],
        );

        $reset->request((string) $request->string('identifier'));

        return back()->with('status', self::SENT);
    }

    public function edit(int $account, string $token, PortalPasswordReset $reset): View
    {
        return view('customer::portal.reset-password', [
            'account' => $account,
            'token' => $token,
            'valid' => $reset->isValid($account, $token),
        ]);
    }

    public function update(PortalPasswordRequest $request, int $account, string $token, PortalPasswordReset $reset): RedirectResponse
    {
        if (! $reset->reset($account, $token, (string) $request->string('password'))) {
            return back()->withErrors(['password' => 'Tautan sudah tidak berlaku. Minta tautan baru.']);
        }

        return redirect()->route('login')->with('status', 'Kata sandi tersimpan. Silakan masuk.');
    }
}
