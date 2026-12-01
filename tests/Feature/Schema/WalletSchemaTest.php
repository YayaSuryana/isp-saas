<?php

namespace Tests\Feature\Schema;

use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\Voucher;
use App\Modules\Wallet\Models\VoucherBatch;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class WalletSchemaTest extends SchemaTestCase
{
    public function test_wallet_tables_exist(): void
    {
        $this->assertTablesExist(['hotspot_profiles', 'reseller_wallets', 'wallet_transactions', 'voucher_batches', 'vouchers']);
    }

    public function test_wallet_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([
            HotspotProfile::class, ResellerWallet::class, WalletTransaction::class, VoucherBatch::class, Voucher::class,
        ]);
    }

    public function test_wallet_balance_cannot_go_below_zero(): void
    {
        $wallet = ResellerWallet::factory()->create(['balance' => 1000]);

        $this->assertQueryRejected(
            fn () => DB::table('reseller_wallets')->where('id', $wallet->id)->update(['balance' => -1]),
            'reseller_wallets_balance_non_negative',
        );
    }

    public function test_wallet_transactions_reject_update_and_delete(): void
    {
        $transaction = WalletTransaction::factory()->create();

        $this->assertQueryRejected(
            fn () => DB::table('wallet_transactions')->where('id', $transaction->id)->update(['amount' => 1]),
            'wallet_transactions is append-only',
        );
        $this->assertQueryRejected(
            fn () => DB::table('wallet_transactions')->where('id', $transaction->id)->delete(),
            'wallet_transactions is append-only',
        );
    }

    public function test_idempotency_key_is_unique(): void
    {
        $transaction = WalletTransaction::factory()->create();

        $this->assertQueryRejected(
            fn () => WalletTransaction::factory()->create(['idempotency_key' => $transaction->idempotency_key]),
            'wallet_transactions_idempotency_key_unique',
        );
    }
}
