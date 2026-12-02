<?php

namespace Tests\Feature\Wallet;

use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * wallet:reconcile reports wallets whose balance differs from the ledger.
 */
class ReconcileWalletsCommandTest extends TestCase
{
    use RefreshDatabase;

    private function walletWithMovements(?int $tenantId = null): ResellerWallet
    {
        $wallet = ResellerWallet::factory()->create(array_filter(['tenant_id' => $tenantId, 'balance' => 0]));

        app(TenantContext::class)->run($wallet->tenant_id, function () use ($wallet): void {
            $wallets = app(WalletService::class);
            $wallets->credit($wallet->id, '50000', "topup-{$wallet->id}");
            $wallets->debit($wallet->id, '12500', "voucher-{$wallet->id}");
        });

        return $wallet;
    }

    public function test_clean_ledgers_pass(): void
    {
        $this->walletWithMovements();
        $this->walletWithMovements();
        ResellerWallet::factory()->create(['balance' => 0]);

        $this->artisan('wallet:reconcile')
            ->expectsOutput('Semua 3 wallet cocok dengan ledger.')
            ->assertExitCode(0);
    }

    public function test_balance_changed_outside_the_service_is_reported(): void
    {
        $wallet = $this->walletWithMovements();
        DB::table('reseller_wallets')->where('id', $wallet->id)->update(['balance' => '40000.00']);

        $this->artisan('wallet:reconcile')
            ->expectsOutput('1 dari 1 wallet tidak cocok dengan ledger.')
            ->expectsTable(
                ['Tenant', 'Wallet', 'Saldo', 'Jumlah ledger', 'balance_after terakhir', 'Selisih', 'Masalah'],
                [[$wallet->tenant_id, $wallet->code, '40000.00', '37500.00', '37500.00', '2500.00', 'Saldo berbeda dengan jumlah mutasi ledger.']],
            )
            ->assertExitCode(1);
    }

    public function test_broken_balance_after_chain_is_reported(): void
    {
        $wallet = $this->walletWithMovements();
        DB::table('wallet_transactions')->insert([
            'tenant_id' => $wallet->tenant_id, 'code' => 'TRX-WLT-RUSAK', 'wallet_id' => $wallet->id, 'type' => 'credit',
            'amount' => '1000.00', 'balance_after' => '37500.00', 'idempotency_key' => 'rusak', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('wallet_transactions')->insert([
            'tenant_id' => $wallet->tenant_id, 'code' => 'TRX-WLT-RUSAK2', 'wallet_id' => $wallet->id, 'type' => 'debit',
            'amount' => '1000.00', 'balance_after' => '37500.00', 'idempotency_key' => 'rusak2', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('wallet:reconcile')
            ->expectsOutputToContain('Rantai balance_after putus di TRX-WLT-RUSAK.')
            ->assertExitCode(1);
    }

    public function test_tenant_option_limits_the_check(): void
    {
        $broken = $this->walletWithMovements();
        $clean = $this->walletWithMovements();
        DB::table('reseller_wallets')->where('id', $broken->id)->update(['balance' => '1.00']);

        $this->artisan('wallet:reconcile', ['--tenant' => $clean->tenant_id])->assertExitCode(0);
        $this->artisan('wallet:reconcile', ['--tenant' => $broken->tenant_id])->assertExitCode(1);
        $this->artisan('wallet:reconcile', ['--tenant' => 999999])->expectsOutput('Tenant 999999 tidak ditemukan.')->assertExitCode(1);
    }
}
