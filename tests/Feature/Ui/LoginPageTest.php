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

    public function test_login_page_names_who_signs_in_where(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Pelanggan, tagihan, jaringan, dan tiket ISP dalam satu panel.')
            ->assertSeeInOrder(['Staf kantor', 'Pelanggan', 'Teknisi lapangan'])
            ->assertSee('href="'.route('teknisi.login').'"', false)
            ->assertSee('href="'.route('portal.password.request').'"', false);
    }

    public function test_password_field_has_a_toggle_and_the_form_a_busy_label(): void
    {
        $this->get(route('login'))
            ->assertSee('data-isp-password-toggle="password"', false)
            ->assertSee('aria-label="Tampilkan password"', false)
            ->assertSee('data-isp-busy-form', false)
            ->assertSee('data-busy-label="Memproses…"', false);
    }

    public function test_failed_sign_in_shows_the_error_above_the_form(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'salah']);

        $this->get(route('login'))
            ->assertSeeInOrder(['role="alert"', 'Email, ID pelanggan, atau password salah.', '<form'], false);
    }

    public function test_after_a_failed_sign_in_the_password_field_takes_focus(): void
    {
        $this->assertMatchesRegularExpression('/id="email"[^>]*autofocus/s', $this->get(route('login'))->getContent());

        $user = User::factory()->create();
        $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'salah']);

        $page = $this->get(route('login'))->getContent();

        $this->assertSame(1, substr_count($page, 'autofocus'));
        $this->assertMatchesRegularExpression('/id="password"[^>]*autofocus aria-describedby="login-errors"/s', $page);
    }

    public function test_customer_password_page_shares_the_sign_in_shell(): void
    {
        $this->get(route('portal.password.request'))
            ->assertOk()
            ->assertSeeText('Pelanggan, tagihan, jaringan, dan tiket ISP dalam satu panel.')
            ->assertSeeText('Atur kata sandi');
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
