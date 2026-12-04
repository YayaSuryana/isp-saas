<?php

namespace Tests\Feature\Portal;

use App\Modules\Core\Http\Requests\LoginRequest;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Http\Controllers\Portal\PasswordResetController;
use App\Modules\Customer\Models\CustomerAccount;
use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageChannel;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Modules\Helpdesk\Integrations\OutgoingMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * One /login for staff and customers (PRT-A), separate guards, and the
 * customer password reset that doubles as first activation (PRT-C).
 */
class PortalAuthTest extends PortalTestCase
{
    private function messages(): FakeMessageDriver
    {
        return app(MessageDriver::class);
    }

    public function test_a_customer_logs_in_with_email_and_lands_on_the_portal(): void
    {
        $this->post(route('login.store'), ['email' => 'BUDI@mail.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('portal.home'));

        $this->assertAuthenticatedAs($this->budiAccount, 'customer');
        $this->assertGuest('web');
        $this->assertNotNull(DB::table('customer_accounts')->where('id', $this->budiAccount->id)->value('last_login_at'));

        $this->get(route('portal.home'))->assertOk()->assertSeeText('Halo, Budi')->assertSeeText('ID CUST-00001');
    }

    public function test_a_customer_logs_in_with_the_customer_id_of_the_right_isp(): void
    {
        // Budi and Tono share CUST-00001 at different ISPs; the password decides.
        $this->post(route('login.store'), ['email' => 'cust-00001', 'password' => 'rahasia-tono'])
            ->assertRedirect(route('portal.home'));

        $this->assertAuthenticatedAs($this->tonoAccount, 'customer');
        $this->get(route('portal.home'))->assertOk()->assertSeeText('Halo, Tono');
    }

    public function test_the_same_id_and_password_at_two_isps_is_refused(): void
    {
        DB::table('customer_accounts')->where('id', $this->tonoAccount->id)->update(['password' => Hash::make(self::PASSWORD)]);

        $this->from(route('login'))->post(route('login.store'), ['email' => 'CUST-00001', 'password' => self::PASSWORD])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'ID pelanggan ini terdaftar di lebih dari satu ISP. Masuk dengan email Anda.']);
        $this->assertGuest('customer');

        $this->post(route('login.store'), ['email' => 'budi@mail.test', 'password' => self::PASSWORD])->assertRedirect(route('portal.home'));
        $this->assertAuthenticatedAs($this->budiAccount, 'customer');
    }

    public function test_wrong_password_and_terminated_customers_get_the_same_message(): void
    {
        $this->post(route('login.store'), ['email' => 'budi@mail.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => LoginRequest::FAILED]);

        DB::table('customers')->where('id', $this->budi->id)->update(['status' => 'terminated']);
        $this->post(route('login.store'), ['email' => 'budi@mail.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['email' => LoginRequest::FAILED]);

        $this->assertGuest('customer');
    }

    public function test_staff_still_log_in_on_the_same_form(): void
    {
        $user = $this->userWithRole(SystemRole::Helpdesk, attributes: ['email' => 'cs@isp.test']);

        $this->post(route('login.store'), ['email' => 'cs@isp.test', 'password' => 'password'])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertGuest('customer');
    }

    public function test_guards_do_not_mix(): void
    {
        $this->get(route('portal.home'))->assertRedirect(route('login'));

        $this->asCustomer($this->budiAccount);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->nextRequest()->get(route('login'))->assertRedirect(route('portal.home'));

        $this->post(route('portal.logout'))->assertRedirect(route('login'));
        $this->assertGuest('customer');
    }

    public function test_staff_cannot_open_the_portal(): void
    {
        $this->actingAs($this->userWithRole(SystemRole::Helpdesk));

        $this->get(route('portal.home'))->assertRedirect(route('login'));
        $this->nextRequest()->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_a_terminated_customer_is_logged_out_on_the_next_request(): void
    {
        $this->asCustomer($this->budiAccount);
        DB::table('customers')->where('id', $this->budi->id)->update(['status' => 'terminated']);

        $this->get(route('portal.home'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest('customer');
    }

    public function test_reset_link_goes_by_email_without_the_link_in_the_log_and_sets_the_password(): void
    {
        $this->post(route('portal.password.email'), ['identifier' => 'cust-00002'])
            ->assertSessionHas('status', PasswordResetController::SENT);

        $sent = $this->messages()->calls('send');
        $this->assertCount(1, $sent);
        /** @var OutgoingMessage $message */
        $message = $sent[0]->arguments[0];
        $this->assertSame([MessageChannel::Email, 'sari@mail.test'], [$message->channel, $message->recipient]);
        $this->assertMatchesRegularExpression('#/atur-kata-sandi/'.$this->sariAccount->id.'/([A-Za-z0-9]{64})#', $message->body);
        preg_match('#/atur-kata-sandi/\d+/([A-Za-z0-9]{64})#', $message->body, $match);

        $logged = json_decode(DB::table('notification_logs')->value('payload'), true);
        $this->assertStringNotContainsString($match[1], $logged['body']);
        $this->assertStringNotContainsString($match[1], (string) DB::table('customer_password_reset_tokens')->value('token'));

        $this->get(route('portal.password.reset', [$this->sariAccount->id, $match[1]]))->assertOk()->assertSeeText('Kata sandi baru');
        $this->post(route('portal.password.reset.update', [$this->sariAccount->id, $match[1]]), ['password' => 'sandi-baru-sari', 'password_confirmation' => 'sandi-baru-sari'])
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => 'sari@mail.test', 'password' => 'sandi-baru-sari'])->assertRedirect(route('portal.home'));

        // Single use.
        $this->post(route('portal.logout'));
        $this->get(route('portal.password.reset', [$this->sariAccount->id, $match[1]]))->assertOk()->assertSeeText('Tautan tidak berlaku');
        $this->assertSame(['via' => 'portal', 'customer_id' => $this->sari->id], $this->lastAudit('portal_password_reset', (new CustomerAccount)->getMorphClass())['new']);
    }

    public function test_first_activation_creates_the_account_and_falls_back_to_whatsapp(): void
    {
        $service = $this->service('2026-11-01 08:00');
        DB::table('customers')->where('id', $service->customer_id)->update(['code' => 'CUST-00077', 'email' => null, 'phone' => '0812-1111-2222']);

        $this->post(route('portal.password.email'), ['identifier' => 'CUST-00077'])->assertSessionHas('status');

        $this->assertSame(1, DB::table('customer_accounts')->where('customer_id', $service->customer_id)->whereNull('password')->count());
        $message = $this->messages()->calls('send')[0]->arguments[0];
        $this->assertSame([MessageChannel::WhatsApp, '6281211112222'], [$message->channel, $message->recipient]);
    }

    public function test_an_unknown_identifier_gets_the_same_answer_and_sends_nothing(): void
    {
        $this->post(route('portal.password.email'), ['identifier' => 'tidak-ada@mail.test'])
            ->assertSessionHas('status', PasswordResetController::SENT);

        $this->messages()->assertNotCalled('send');
    }

    public function test_an_expired_link_is_refused(): void
    {
        $this->post(route('portal.password.email'), ['identifier' => 'budi@mail.test']);
        preg_match('#/atur-kata-sandi/\d+/([A-Za-z0-9]{64})#', $this->messages()->calls('send')[0]->arguments[0]->body, $match);

        $this->at('2026-12-05 10:01');

        $this->post(route('portal.password.reset.update', [$this->budiAccount->id, $match[1]]), ['password' => 'sandi-baru-budi', 'password_confirmation' => 'sandi-baru-budi'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check(self::PASSWORD, DB::table('customer_accounts')->where('id', $this->budiAccount->id)->value('password')));
    }

    public function test_the_customer_changes_the_portal_password(): void
    {
        $this->asCustomer($this->budiAccount);

        $this->put(route('portal.account.password'), ['current_password' => 'salah', 'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('portal.account.password'), ['current_password' => self::PASSWORD, 'password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'])
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('sandi-baru-1', DB::table('customer_accounts')->where('id', $this->budiAccount->id)->value('password')));
        $audit = $this->lastAudit('portal_password_changed', (new CustomerAccount)->getMorphClass());
        $this->assertSame([null, ['via' => 'portal', 'customer_id' => $this->budi->id]], [$audit['user_id'], $audit['new']]);
    }
}
