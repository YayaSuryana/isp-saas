<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Jobs\SendPaymentReceipt;
use App\Modules\Billing\Models\CashAccount;
use App\Modules\Billing\Services\InvoicePaid;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

/**
 * Cashier (admin-kasir.png): only Keuangan (billing.cashier); one
 * transaction writes the payment, the cash transaction and the account
 * balance; change and partial payments; InvoicePaid once.
 */
class CashierTest extends PaymentTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return ['invoice_id' => $this->invoice->id, 'amount' => '133200', 'cash_account_id' => $this->cash->id, 'reference_number' => 'KAS-20261204-0001', 'notes' => 'Diterima di loket.', ...$overrides];
    }

    private function pay(array $overrides = [])
    {
        return $this->from(route('billing.index'))->post(route('billing.invoices.payments.store', $this->invoice), $this->form($overrides));
    }

    public function test_only_keuangan_can_use_the_cashier(): void
    {
        foreach ([SystemRole::AdminCabang, SystemRole::Noc, SystemRole::Helpdesk, SystemRole::Eksekutif, SystemRole::Teknisi] as $role) {
            $this->signIn($this->userWithRole($role));
            $this->get(route('billing.index'))->assertOk()->assertDontSeeText('Bayar di Kasir')->assertDontSee('id="cashier-'.$this->invoice->id.'"', false);
            $this->pay()->assertForbidden();
        }
        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->pay()->assertForbidden();
        $this->assertSame(0, DB::table('payments')->count());

        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->get(route('billing.index'))->assertOk()->assertSeeText('Bayar di Kasir')->assertSeeText('Kasir Pembayaran Tagihan Manual')->assertSeeText('0812-3456-7890');
    }

    public function test_exact_payment_settles_the_invoice_in_one_go(): void
    {
        Event::fake([InvoicePaid::class]);
        Queue::fake();
        $operator = $this->userWithRole(SystemRole::Keuangan);
        $this->signIn($operator);
        $this->at('2026-12-04 10:00');

        $this->pay(['send_receipt' => '1'])->assertRedirect(route('billing.index'))
            ->assertSessionHas('status', 'Pembayaran Rp133.200 untuk INV-202612-00001 tercatat. Invoice lunas. Kwitansi WhatsApp diantrekan.')
            ->assertSessionHas('receipt_url');

        $payment = DB::table('payments')->sole();
        $this->assertSame(['manual', 'KAS-20261204-0001', '133200.00', 'tunai', $operator->id, $this->cash->id, 'Diterima di loket.'], [$payment->gateway, $payment->reference_number, $payment->amount, $payment->payment_method, $payment->received_by, $payment->cash_account_id, $payment->notes]);
        $this->assertSame('paid', $this->invoiceRow()->status);
        $cash = DB::table('cash_transactions')->sole();
        $this->assertSame(['income', '133200.00', 'payments', $payment->id, $operator->id], [$cash->type, $cash->amount, $cash->reference_type, $cash->reference_id, $cash->created_by]);
        $this->assertSame('Pembayaran Tagihan', DB::table('finance_categories')->where('id', $cash->finance_category_id)->value('name'));
        $this->assertSame('633200.00', DB::table('cash_accounts')->where('id', $this->cash->id)->value('balance'));
        Event::assertDispatchedTimes(InvoicePaid::class, 1);
        Queue::assertPushed(SendPaymentReceipt::class, fn (SendPaymentReceipt $job) => $job->paymentId === $payment->id);
    }

    public function test_more_cash_gives_change_and_less_is_a_partial_payment(): void
    {
        Event::fake([InvoicePaid::class]);
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->pay(['amount' => '100.000', 'reference_number' => 'KAS-1'])
            ->assertSessionHas('status', 'Pembayaran Rp100.000 untuk INV-202612-00001 tercatat. Sisa tagihan Rp33.200.');
        $this->assertSame('unpaid', $this->invoiceRow()->status);
        Event::assertNotDispatched(InvoicePaid::class);

        $this->pay(['amount' => '50000', 'reference_number' => 'KAS-2'])
            ->assertSessionHas('status', 'Pembayaran Rp33.200 untuk INV-202612-00001 tercatat. Invoice lunas. Kembalian Rp16.800.');
        $this->assertSame(['100000.00', '33200.00'], DB::table('payments')->orderBy('id')->pluck('amount')->all());
        $kasir = json_decode(DB::table('payments')->orderByDesc('id')->value('gateway_response'), true)['kasir'];
        ksort($kasir);
        $this->assertSame(['change' => '16800.00', 'tendered' => '50000.00'], $kasir);
        $this->assertSame('633200.00', DB::table('cash_accounts')->where('id', $this->cash->id)->value('balance'), 'Kas bertambah sebesar tagihan, bukan uang yang diserahkan.');
        Event::assertDispatchedTimes(InvoicePaid::class, 1);

        $this->pay(['reference_number' => 'KAS-3'])->assertSessionHasErrors(['cashier' => 'Invoice INV-202612-00001 tidak bisa dibayar: statusnya paid.']);
    }

    public function test_validation(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->pay(['reference_number' => 'KAS-DUP', 'amount' => '1000']);

        $this->pay(['amount' => '0', 'reference_number' => 'KAS-DUP'])->assertSessionHasErrors([
            'amount' => 'Nominal harus lebih dari nol.', 'reference_number' => 'Nomor referensi ini sudah dipakai pembayaran lain.',
        ]);
        $this->pay(['amount' => '1.5', 'reference_number' => '', 'cash_account_id' => ''])->assertSessionHasErrors([
            'amount' => 'Nominal berupa rupiah bulat, mis. 329000 atau 329.000.', 'reference_number' => 'Nomor referensi wajib diisi.', 'cash_account_id' => 'Pilih metode pembayaran.',
        ]);

        $closed = CashAccount::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'is_active' => false]);
        $this->pay(['cash_account_id' => $closed->id, 'reference_number' => 'KAS-X'])->assertSessionHasErrors(['cashier' => 'Akun kas tidak ditemukan atau tidak aktif.']);
        $this->assertSame(1, DB::table('payments')->count());
    }

    public function test_branch_bound_cashier_cannot_pay_other_branches(): void
    {
        $otherBranch = $this->branch();
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $otherBranch->id, 'area_id' => Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $otherBranch->id])->id, 'name' => 'Pelanggan Cimahi']);
        InternetService::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'router_id' => $this->router->id, 'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'status' => 'active', 'installed_at' => '2026-10-01 01:00:00']);
        $this->generate();
        $foreign = DB::table('invoices')->where('customer_id', $customer->id)->value('id');
        $this->signIn($this->userWithRole(SystemRole::Keuangan, branch: $this->branchA));

        $this->get(route('billing.index'))->assertOk()->assertSeeText('Budi Santoso')->assertDontSeeText('Pelanggan Cimahi');
        $this->post(route('billing.invoices.payments.store', $foreign), $this->form(['invoice_id' => $foreign]))->assertNotFound();
    }
}
