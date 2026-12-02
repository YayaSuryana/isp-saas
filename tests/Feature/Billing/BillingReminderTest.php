<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Payment reminders through the broadcast path (decision NTF-F). The
 * December invoice (Rp133.200) is due on 10 December; with 3 days before,
 * it is reminded from 7 December, once. Queue: sync.
 */
class BillingReminderTest extends PaymentTestCase
{
    private function messages(): FakeMessageDriver
    {
        return app(MessageDriver::class);
    }

    private function remind(array $options = []): string
    {
        Artisan::call('billing:remind', $options);

        return Artisan::output();
    }

    public function test_an_invoice_due_soon_is_reminded_once_after_the_reminder_time(): void
    {
        $this->at('2026-12-06 10:00');
        $this->remind();
        $this->assertCount(0, $this->messages()->sent(), '6 Desember: belum H-3.');

        $this->at('2026-12-07 08:55');
        $this->assertStringContainsString('Tidak ada tenant yang dijalankan', $this->remind());

        $this->at('2026-12-07 09:00');
        $this->remind();

        $sent = $this->messages()->sent();
        $this->assertCount(1, $sent);
        $this->assertSame('6281234567890', $sent[0]->recipient);
        $this->assertStringContainsString("Halo Budi Santoso, tagihan internet {$this->invoice->invoice_number} periode Desember 2026 sebesar Rp133.200 jatuh tempo 10 Desember 2026.", $sent[0]->body);
        $log = DB::table('notification_logs')->sole();
        $this->assertSame(['billing_reminder', 'sent', "reminder:{$this->invoice->id}:due", $this->invoice->id], [$log->template, $log->status, $log->dedup_key, $log->invoice_id]);

        $this->remind(['--force' => true]);
        $this->at('2026-12-08 09:30');
        $this->remind();
        $this->assertCount(1, $this->messages()->sent(), 'Satu kali per invoice.');
    }

    public function test_a_missed_day_is_caught_up_and_paid_invoices_are_left_out(): void
    {
        $other = $this->service('2026-10-01 08:00');
        $this->generate();
        app(TenantContext::class)->run($this->tenant->id, fn () => app(PaymentService::class)->recordCashier(
            $this->invoice->id, '133200', $this->cash->id, 'KAS-1', null, $this->userWithRole(SystemRole::Keuangan)->id,
        ));

        $this->at('2026-12-09 09:00');
        $this->remind();

        $this->assertCount(1, $this->messages()->sent());
        $this->assertSame([$other->customer_id], DB::table('notification_logs')->where('template', 'billing_reminder')->pluck('customer_id')->all());
    }

    public function test_the_remaining_amount_of_a_partly_paid_invoice_is_shown(): void
    {
        app(TenantContext::class)->run($this->tenant->id, fn () => app(PaymentService::class)->recordCashier(
            $this->invoice->id, '100000', $this->cash->id, 'KAS-1', null, $this->userWithRole(SystemRole::Keuangan)->id,
        ));
        $this->at('2026-12-08 09:00');

        $this->remind();

        $this->assertStringContainsString('sebesar Rp33.200 jatuh tempo', $this->messages()->sent()[0]->body);
    }

    public function test_finance_sends_reminders_by_hand_at_most_once_a_day(): void
    {
        $this->at('2026-12-12 10:00');
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->get(route('billing.index', ['period' => '2026-12']))->assertOk()
            ->assertSeeText('Kirim Pengingat Massal (WhatsApp)')->assertSeeText('Pengingat WhatsApp dikirim ke 1 tagihan belum lunas');
        $this->post(route('billing.reminders.store'), ['period' => '2026-12'])->assertRedirect()
            ->assertSessionHas('status', '1 pengingat WhatsApp diantrekan dan dikirim bertahap. Tagihan yang sudah diingatkan hari ini dilewati.');
        $this->post(route('billing.reminders.store'), ['period' => '2026-12']);

        $this->assertCount(1, $this->messages()->sent());
        $this->assertStringContainsString('sudah lewat jatuh tempo 10 Desember 2026.', $this->messages()->sent()[0]->body);

        $this->at('2026-12-13 10:00');
        $this->post(route('billing.reminders.store'), ['period' => '2026-12']);
        $this->assertCount(2, $this->messages()->sent(), 'Hari berikutnya boleh lagi.');
    }

    public function test_only_holders_of_billing_reminder_send_see_and_use_the_button(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->get(route('billing.index'))->assertOk()->assertDontSeeText('Kirim Pengingat Massal');
        $this->post(route('billing.reminders.store'), ['period' => '2026-12'])->assertForbidden();
        $this->assertCount(0, $this->messages()->sent());
    }
}
