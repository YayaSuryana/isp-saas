<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Rbac\SystemRole;
use Illuminate\Testing\TestResponse;

/**
 * Decision K3 (S2.5): users of an inactive, expired, or deleted tenant are
 * refused at login and lose a running session. Superadmin is not refused.
 */
class TenantAccessTest extends CoreScreenTestCase
{
    private function login(string $email): TestResponse
    {
        return $this->from(route('login'))->post(route('login.store'), ['email' => $email, 'password' => 'password']);
    }

    public function test_user_of_inactive_tenant_cannot_sign_in(): void
    {
        $user = $this->userWithRole(SystemRole::AdminCabang);
        $this->tenant->update(['is_active' => false]);

        $this->login($user->email)->assertSessionHasErrors(['email' => 'Akun ISP Anda tidak aktif. Hubungi pengelola platform.']);
        $this->assertGuest();
    }

    public function test_user_of_expired_tenant_sees_the_end_date(): void
    {
        $user = $this->userWithRole(SystemRole::Keuangan);
        $this->tenant->update(['expired_at' => '2026-11-30 00:00:00']);

        $this->login($user->email)->assertSessionHasErrors(['email' => 'Masa langganan ISP Anda berakhir pada 30 November 2026. Hubungi pengelola platform.']);
        $this->assertGuest();
    }

    public function test_tenant_valid_until_a_future_date_can_sign_in(): void
    {
        $user = $this->userWithRole(SystemRole::Keuangan);
        $this->tenant->update(['expired_at' => now()->addDay()]);

        $this->login($user->email)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_of_deleted_tenant_cannot_sign_in(): void
    {
        $user = $this->userWithRole(SystemRole::AdminCabang);
        $this->tenant->delete();

        $this->login($user->email)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_wrong_password_does_not_reveal_tenant_state(): void
    {
        $user = $this->userWithRole(SystemRole::AdminCabang);
        $this->tenant->update(['is_active' => false]);

        $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email, ID pelanggan, atau password salah.']);
    }

    public function test_running_session_ends_when_tenant_is_deactivated(): void
    {
        $user = $this->userWithRole(SystemRole::AdminCabang);
        $this->signIn($user)->get(route('dashboard'))->assertOk();

        $this->tenant->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun ISP Anda tidak aktif. Hubungi pengelola platform.']);
        $this->assertGuest();
    }

    public function test_running_session_ends_when_user_is_deactivated(): void
    {
        $user = $this->userWithRole(SystemRole::Noc);
        $this->signIn($user)->get(route('dashboard'))->assertOk();

        $user->forceFill(['is_active' => false])->saveQuietly();

        $this->get(route('dashboard'))->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi admin ISP Anda.']);
        $this->assertGuest();
    }

    public function test_json_request_receives_403_with_reason(): void
    {
        $user = $this->userWithRole(SystemRole::AdminCabang);
        $this->tenant->update(['is_active' => false]);

        $this->signIn($user)->getJson(route('dashboard'))
            ->assertForbidden()
            ->assertJson(['message' => 'Akun ISP Anda tidak aktif. Hubungi pengelola platform.']);
    }

    public function test_superadmin_of_inactive_tenant_keeps_access(): void
    {
        $superadmin = $this->userWithRole(SystemRole::Superadmin);
        $this->tenant->update(['is_active' => false, 'expired_at' => now()->subDay()]);

        $this->login($superadmin->email)->assertRedirect(route('dashboard'));
        $this->get(route('settings.tenants.index'))->assertOk();
    }
}
