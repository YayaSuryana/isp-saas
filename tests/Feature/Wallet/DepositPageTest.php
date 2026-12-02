<?php

namespace Tests\Feature\Wallet;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Services\VoucherBatchService;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Feature\Core\CoreScreenTestCase;

/**
 * Billing → Manajemen Deposit (S3.7): what each role sees and may do.
 * docs/rbac.md: wallet.view for everyone internal, top-up for Superadmin,
 * Admin Cabang, Keuangan; vouchers also for the Reseller, on its own wallet.
 */
class DepositPageTest extends CoreScreenTestCase
{
    private HotspotProfile $profile;

    private User $reseller;

    private ResellerWallet $ownWallet;

    private ResellerWallet $lowWallet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->profile = HotspotProfile::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Voucher 1 Hari', 'reseller_price' => '4000.00']);
        $this->reseller = $this->userWithRole(SystemRole::Reseller, attributes: ['name' => 'Bayu Saputra']);
        $this->ownWallet = $this->wallet($this->reseller, 'RSL-001', '500000');
        $this->lowWallet = $this->wallet($this->userWithRole(SystemRole::Reseller, attributes: ['name' => 'Siti Aminah']), 'RSL-002', '60000');
    }

    private function wallet(User $owner, string $code, string $balance): ResellerWallet
    {
        $wallet = ResellerWallet::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $owner->id, 'code' => $code, 'balance' => 0]);
        app(TenantContext::class)->run($this->tenant->id, fn () => app(WalletService::class)->credit($wallet->id, $balance, "awal-{$code}", 'Setoran awal'));

        return $wallet;
    }

    private function balance(ResellerWallet $wallet): string
    {
        return (string) DB::table('reseller_wallets')->where('id', $wallet->id)->value('balance');
    }

    public function test_keuangan_sees_agents_cards_and_ledger(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->get(route('billing.wallet.index'))->assertOk()
            ->assertSeeText('Manajemen Deposit')
            ->assertSeeText('Rp560.000')
            ->assertSeeText('2 agen terdaftar')
            ->assertSeeText('1 agen')
            ->assertSeeText('Saldo di bawah Rp100.000')
            ->assertSeeTextInOrder(['Daftar Mitra Agen', 'RSL-001', 'Bayu Saputra', 'RSL-002', 'Saldo Rendah', 'Siti Aminah'])
            ->assertSeeText('Buku Mutasi Wallet')
            ->assertSeeText('Setoran awal')
            ->assertSee('id="topup-modal"', false)
            ->assertSee('id="batch-modal"', false);
    }

    public function test_reseller_only_sees_its_own_wallet(): void
    {
        $this->signIn($this->reseller);

        $this->get(route('billing.wallet.index'))->assertOk()
            ->assertSeeText('Saldo Wallet Anda')
            ->assertSeeText('Rp500.000')
            ->assertDontSeeText('Siti Aminah')
            ->assertDontSeeText('Daftar Mitra Agen')
            ->assertDontSee('id="topup-modal"', false)
            ->assertSee('id="batch-modal"', false);

        $this->get(route('billing.wallet.index', ['wallet' => $this->lowWallet->id]))->assertForbidden();
    }

    public function test_low_balance_threshold_comes_from_settings(): void
    {
        Setting::factory()->create(['tenant_id' => $this->tenant->id, 'group' => 'wallet', 'key' => 'low_balance_threshold', 'value' => '50000']);
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->get(route('billing.wallet.index'))->assertOk()
            ->assertSeeText('Saldo di bawah Rp50.000')
            ->assertSeeText('0 agen')
            ->assertDontSeeText('Saldo Rendah (1)');
    }

    public function test_ledger_filters_by_type(): void
    {
        app(TenantContext::class)->run($this->tenant->id, fn () => app(VoucherBatchService::class)->generate($this->reseller->id, $this->profile->id, 5, 'req-ledger'));
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->get(route('billing.wallet.index', ['wallet' => $this->ownWallet->id, 'type' => 'debit']))->assertOk()
            ->assertSeeText('Batch voucher Voucher 1 Hari × 5')
            ->assertDontSeeText('Setoran awal');
        $this->get(route('billing.wallet.index', ['wallet' => $this->ownWallet->id, 'type' => 'credit']))->assertOk()
            ->assertSeeText('Setoran awal')
            ->assertDontSeeText('Batch voucher Voucher 1 Hari × 5');
    }

    public function test_keuangan_records_a_top_up_once_per_form(): void
    {
        $keuangan = $this->userWithRole(SystemRole::Keuangan);
        $this->signIn($keuangan);
        $form = ['amount' => '250000', 'method' => 'transfer', 'note' => 'BCA 0012', 'token' => (string) Str::uuid()];

        $this->post(route('billing.wallets.topups.store', $this->lowWallet), $form)
            ->assertRedirect(route('billing.wallet.index', ['wallet' => $this->lowWallet->id]))
            ->assertSessionHas('status', fn (string $message) => str_contains($message, 'Top-up Rp250.000 untuk RSL-002 tercatat'));
        $this->post(route('billing.wallets.topups.store', $this->lowWallet), $form)
            ->assertSessionHas('status', fn (string $message) => str_contains($message, 'sudah tercatat sebelumnya'));

        $this->assertSame('310000.00', $this->balance($this->lowWallet));
        $row = DB::table('wallet_transactions')->where('idempotency_key', 'topup:'.$form['token'])->first();
        $this->assertSame('Transfer bank · BCA 0012', $row->description);
        $this->assertSame($keuangan->id, $row->created_by);
        $this->assertSame(0, Artisan::call('wallet:reconcile'));
    }

    public function test_top_up_validation(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->post(route('billing.wallets.topups.store', $this->lowWallet), ['amount' => '1.000.000', 'method' => 'cek', 'token' => 'x'])
            ->assertSessionHasErrors([
                'amount' => 'Nominal berupa angka, paling banyak dua desimal, tanpa titik ribuan. Contoh: 500000.',
                'method' => 'Cara setoran tidak valid.',
                'token' => 'Formulir kedaluwarsa. Muat ulang halaman.',
            ]);
        $this->post(route('billing.wallets.topups.store', $this->lowWallet), ['amount' => '0', 'method' => 'tunai', 'token' => (string) Str::uuid()])
            ->assertSessionHasErrors(['amount' => 'Nominal harus lebih dari nol.']);

        $this->assertSame('60000.00', $this->balance($this->lowWallet));
    }

    public function test_roles_without_top_up_permission_are_refused(): void
    {
        $form = ['amount' => '1000', 'method' => 'tunai', 'token' => (string) Str::uuid()];

        foreach ([SystemRole::Noc, SystemRole::Eksekutif] as $role) {
            $this->signIn($this->userWithRole($role));
            $this->get(route('billing.wallet.index'))->assertOk()->assertDontSee('id="topup-modal"', false)->assertDontSee('id="batch-modal"', false);
            $this->post(route('billing.wallets.topups.store', $this->ownWallet), $form)->assertForbidden();
            $this->post(route('billing.voucher-batches.store', $this->ownWallet), ['hotspot_profile_id' => $this->profile->id, 'qty' => 1, 'request_id' => (string) Str::uuid()])->assertForbidden();
        }

        $this->signIn($this->reseller);
        $this->post(route('billing.wallets.topups.store', $this->ownWallet), $form)->assertForbidden();

        $this->assertSame('500000.00', $this->balance($this->ownWallet));
    }

    public function test_reseller_creates_vouchers_and_follows_the_progress(): void
    {
        $this->signIn($this->reseller);
        $requestId = (string) Str::uuid();

        $this->post(route('billing.voucher-batches.store', $this->ownWallet), ['hotspot_profile_id' => $this->profile->id, 'qty' => 25, 'request_id' => $requestId])
            ->assertRedirect(route('billing.voucher-batches.progress', ['requestId' => $requestId, 'wallet' => $this->ownWallet->id]));

        $this->get(route('billing.voucher-batches.progress', $requestId))->assertOk()->assertSeeText('Status: Selesai');

        $status = $this->getJson(route('billing.voucher-batches.progress.status', $requestId))->assertOk()
            ->assertJson(['status' => 'done', 'generated' => 25, 'total' => 25, 'percent' => 100])->json();

        $page = $this->get($status['batch_url'])->assertOk()->assertSeeText('Batch Voucher #'.$status['batch_id'])->assertSeeText('Belum dipakai');
        $username = DB::table('vouchers')->where('batch_id', $status['batch_id'])->value('username');
        $page->assertSeeText($username);
        $this->assertSame('400000.00', $this->balance($this->ownWallet));
    }

    public function test_batch_with_insufficient_balance_returns_to_the_form(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->from(route('billing.wallet.index', ['wallet' => $this->lowWallet->id]))
            ->post(route('billing.voucher-batches.store', $this->lowWallet), ['form' => 'batch', 'hotspot_profile_id' => $this->profile->id, 'qty' => 20, 'request_id' => (string) Str::uuid()])
            ->assertRedirect(route('billing.wallet.index', ['wallet' => $this->lowWallet->id]))
            ->assertSessionHasErrors(['qty' => 'Saldo wallet tidak cukup: saldo Rp60.000,00, debit Rp80.000,00.']);

        $this->assertSame(0, DB::table('voucher_batches')->count());
        $this->assertSame('60000.00', $this->balance($this->lowWallet));
    }

    public function test_batch_validation(): void
    {
        $this->signIn($this->reseller);
        $foreignProfile = HotspotProfile::factory()->create();

        $this->post(route('billing.voucher-batches.store', $this->ownWallet), ['hotspot_profile_id' => $foreignProfile->id, 'qty' => 0, 'request_id' => 'bukan-uuid'])
            ->assertSessionHasErrors([
                'hotspot_profile_id' => 'Profil voucher tidak ditemukan.',
                'qty' => 'Jumlah voucher paling sedikit 1.',
                'request_id' => 'Formulir kedaluwarsa. Muat ulang halaman.',
            ]);
    }

    public function test_reseller_cannot_touch_other_wallets_or_batches(): void
    {
        $otherBatch = app(TenantContext::class)->run($this->tenant->id, fn () => app(VoucherBatchService::class)->generate($this->lowWallet->user_id, $this->profile->id, 2, 'req-lain'));
        $this->signIn($this->reseller);

        $this->post(route('billing.voucher-batches.store', $this->lowWallet), ['hotspot_profile_id' => $this->profile->id, 'qty' => 1, 'request_id' => (string) Str::uuid()])->assertForbidden();
        $this->get(route('billing.voucher-batches.show', $otherBatch->batchId))->assertForbidden();
        $this->get(route('billing.voucher-batches.progress', 'req-lain'))->assertNotFound();
        $this->getJson(route('billing.voucher-batches.progress.status', 'req-lain'))->assertNotFound();
    }

    public function test_wallet_of_another_tenant_is_not_found(): void
    {
        $foreign = ResellerWallet::factory()->create(['balance' => 0]);
        $this->signIn($this->userWithRole(SystemRole::Superadmin));

        $this->get(route('billing.wallet.index', ['wallet' => $foreign->id]))->assertNotFound();
        $this->post(route('billing.wallets.topups.store', $foreign), ['amount' => '1000', 'method' => 'tunai', 'token' => (string) Str::uuid()])->assertNotFound();
    }

    public function test_reseller_without_wallet_sees_an_empty_state(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Reseller));

        $this->get(route('billing.wallet.index'))->assertOk()
            ->assertSeeText('Belum ada wallet reseller')
            ->assertSeeText('Akun Anda belum punya wallet. Hubungi admin ISP.');
    }
}
