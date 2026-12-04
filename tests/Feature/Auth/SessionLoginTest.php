<?php

namespace Tests\Feature\Auth;

use App\Modules\Core\Http\Requests\LoginRequest;
use App\Modules\Core\Models\User;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_logs_in_and_last_login_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->postJson(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertNoContent();

        $this->assertAuthenticatedAs($user);

        $fresh = app(TenantContext::class)->run($user->tenant_id, fn () => $user->fresh());
        $this->assertNotNull($fresh->last_login_at);
        $this->assertSame('10.20.30.40', $fresh->last_login_ip);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'salah'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_is_rejected_with_the_same_message(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email, ID pelanggan, atau password salah.');

        $this->assertGuest();
        $this->assertNull(app(TenantContext::class)->run($user->tenant_id, fn () => $user->fresh()->last_login_at));
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < LoginRequest::MAX_ATTEMPTS; $attempt++) {
            $this->postJson(route('login'), ['email' => $user->email, 'password' => 'salah'])->assertUnprocessable();
        }

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_user_logs_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('logout'))
            ->assertNoContent();

        $this->assertGuest();
    }
}
