<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\TenantAccess;
use App\Modules\Customer\Services\PortalLogin;
use App\Modules\Customer\Services\PortalLoginOutcome;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * One login for staff and customers (decision PRT-A). The "email" field
 * also takes a customer ID. Staff accounts are tried first; when none
 * matched, the portal account.
 */
class LoginRequest extends FormRequest
{
    public const MAX_ATTEMPTS = 5;

    public const FAILED = 'Email, ID pelanggan, atau password salah.';

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email atau ID pelanggan wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    /**
     * Logs the user in. Inactive users are rejected with the same message as
     * a wrong password, so the response does not reveal which accounts exist.
     * Users of an inactive or expired tenant are rejected afterwards.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identifier = (string) $this->string('email');
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;

        $staff = $isEmail && Auth::guard('web')->attemptWhen(
            ['email' => $identifier, 'password' => (string) $this->string('password')],
            fn (User $user): bool => $user->is_active,
            $this->boolean('remember'),
        );

        if ($staff) {
            RateLimiter::clear($this->throttleKey());
            $this->ensureTenantIsAccessible();

            return;
        }

        $portal = app(PortalLogin::class);
        $outcome = $portal->attempt($identifier, (string) $this->string('password'), $this->boolean('remember'));

        if ($outcome !== PortalLoginOutcome::LoggedIn) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages(['email' => match (true) {
                $outcome === PortalLoginOutcome::Ambiguous && ! $isEmail => 'ID pelanggan ini terdaftar di lebih dari satu ISP. Masuk dengan email Anda.',
                $outcome === PortalLoginOutcome::Ambiguous => 'Email ini terdaftar di lebih dari satu ISP. Hubungi ISP Anda.',
                default => self::FAILED,
            }]);
        }

        RateLimiter::clear($this->throttleKey());

        $reason = $portal->denialReason();

        if ($reason !== null) {
            Auth::guard('customer')->logout();

            throw ValidationException::withMessages(['email' => $reason]);
        }
    }

    /**
     * Runs after the password matched, so the reason (inactive or expired
     * tenant) is only shown to someone who knows the password.
     *
     * @throws ValidationException
     */
    private function ensureTenantIsAccessible(): void
    {
        $user = Auth::guard('web')->user();
        $reason = $user instanceof User ? app(TenantAccess::class)->denialReason($user) : null;

        if ($reason === null) {
            return;
        }

        Auth::guard('web')->logout();

        throw ValidationException::withMessages(['email' => $reason]);
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
        ])->status(429);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
