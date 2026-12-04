<?php

namespace Tests\Feature\Ui;

use App\Modules\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The login form (GET /login) posts to the S2.3 session login and lands on
 * the empty dashboard.
 */
class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_form_is_shown_to_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('<label for="email">Email atau ID pelanggan</label>', false)
            ->assertSee('<label for="password">Password</label>', false);
    }

    public function test_guest_is_sent_to_login_from_root_and_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_through_the_form_reaches_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<h1 class="isp-page-header__title">Dashboard</h1>', false)
            ->assertDontSeeText('Total Pendapatan Bulan Ini');
    }

    public function test_wrong_password_returns_to_the_form_with_the_error(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'salah'])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertSeeText('Email, ID pelanggan, atau password salah.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="'.$user->email.'"', false);

        $this->assertGuest();
    }

    public function test_empty_form_shows_indonesian_messages(): void
    {
        $this->from(route('login'))->post(route('login.store'), [])->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertSeeText('Email atau ID pelanggan wajib diisi.')
            ->assertSeeText('Password wajib diisi.');
    }

    public function test_signed_in_user_is_sent_away_from_the_form(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('login'))->assertRedirect();
    }

    public function test_logout_returns_to_the_login_form(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
