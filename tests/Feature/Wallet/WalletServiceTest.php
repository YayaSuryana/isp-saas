<?php

namespace Tests\Feature\Wallet;

use App\Modules\Core\Models\Tenant;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Modules\Wallet\Services\IdempotencyConflictException;
use App\Modules\Wallet\Services\InsufficientBalanceException;
use App\Modules\Wallet\Services\LedgerIsAppendOnlyException;
use App\Modules\Wallet\Services\WalletNotFoundException;
use App\Modules\Wallet\Services\WalletService;
use App\Modules\Wallet\Services\WalletTransactionType;
use App\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * WalletService rules (S2.9): credit and debit with balance_after,
 * no negative balance, idempotency (WLT-A), append-only ledger.
 */
class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    private ResellerWallet $wallet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wallet = ResellerWallet::factory()->create(['balance' => 0]);
    }

    /**
     * @template T
     *
     * @param  Closure(WalletService): T  $callback
     * @return T
     */
    private function asTenant(Closure $callback, ?int $tenantId = null): mixed
    {
        return app(TenantContext::class)->run($tenantId ?? $this->wallet->tenant_id, fn () => $callback(app(WalletService::class)));
    }

    private function balance(): string
    {
        return (string) DB::table('reseller_wallets')->where('id', $this->wallet->id)->value('balance');
    }

    public function test_credit_then_debit_writes_ledger_rows_with_balance_after(): void
    {
        $credit = $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, '500000', 'topup-1', 'Setoran tunai'));
        $debit = $this->asTenant(fn (WalletService $wallets) => $wallets->debit($this->wallet->id, '125000.50', 'voucher-1', 'Batch voucher'));

        $this->assertSame(WalletTransactionType::Credit, $credit->type);
        $this->assertSame('500000.00', $credit->amount);
        $this->assertSame('500000.00', $credit->balanceAfter);
        $this->assertFalse($credit->replayed);
        $this->assertSame('374999.50', $debit->balanceAfter);
        $this->assertSame('374999.50', $this->balance());
        $this->assertMatchesRegularExpression('/^TRX-WLT-\d{6,}$/', $debit->code);
        $this->assertNotSame($credit->code, $debit->code);

        $this->assertSame(
            [['credit', '500000.00', '500000.00'], ['debit', '125000.50', '374999.50']],
            DB::table('wallet_transactions')->orderBy('id')->get()->map(fn ($row) => [$row->type, $row->amount, $row->balance_after])->all(),
        );
    }

    public function test_debit_larger_than_balance_is_refused_without_changes(): void
    {
        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, '10000', 'topup-1'));

        try {
            $this->asTenant(fn (WalletService $wallets) => $wallets->debit($this->wallet->id, '10000.01', 'voucher-1'));
            $this->fail('Debit melebihi saldo seharusnya ditolak.');
        } catch (InsufficientBalanceException $exception) {
            $this->assertSame('Saldo wallet tidak cukup: saldo Rp10.000,00, debit Rp10.000,01.', $exception->getMessage());
            $this->assertSame('10000.00', $exception->balance);
        }

        $this->assertSame('10000.00', $this->balance());
        $this->assertSame(1, DB::table('wallet_transactions')->count());
    }

    public function test_debit_of_the_whole_balance_leaves_zero(): void
    {
        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, '7500', 'topup-1'));

        $this->assertSame('0.00', $this->asTenant(fn (WalletService $wallets) => $wallets->debit($this->wallet->id, '7500.00', 'voucher-1'))->balanceAfter);
    }

    public function test_same_idempotency_key_applies_once(): void
    {
        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, '20000', 'topup-1'));

        $first = $this->asTenant(fn (WalletService $wallets) => $wallets->debit($this->wallet->id, '5000', 'klik-ganda'));
        $second = $this->asTenant(fn (WalletService $wallets) => $wallets->debit($this->wallet->id, '5000', 'klik-ganda'));

        $this->assertFalse($first->replayed);
        $this->assertTrue($second->replayed);
        $this->assertSame($first->id, $second->id);
        $this->assertSame('15000.00', $this->balance());
        $this->assertSame(2, DB::table('wallet_transactions')->count());
    }

    /**
     * @return array<string, array{Closure(WalletService, int, int): mixed}>
     */
    public static function conflictingReuse(): array
    {
        return [
            'nominal berbeda' => [fn (WalletService $wallets, int $walletId) => $wallets->debit($walletId, '6000', 'kunci-1')],
            'jenis berbeda' => [fn (WalletService $wallets, int $walletId) => $wallets->credit($walletId, '5000', 'kunci-1')],
            'wallet berbeda' => [fn (WalletService $wallets, int $walletId, int $otherWalletId) => $wallets->debit($otherWalletId, '5000', 'kunci-1')],
        ];
    }

    #[DataProvider('conflictingReuse')]
    public function test_reusing_a_key_for_another_request_is_a_conflict(Closure $reuse): void
    {
        $other = ResellerWallet::factory()->create(['tenant_id' => $this->wallet->tenant_id, 'balance' => 0]);
        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, '20000', 'topup-1'));
        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($other->id, '20000', 'topup-2'));
        $this->asTenant(fn (WalletService $wallets) => $wallets->debit($this->wallet->id, '5000', 'kunci-1'));

        $this->expectException(IdempotencyConflictException::class);

        $this->asTenant(fn (WalletService $wallets) => $reuse($wallets, $this->wallet->id, $other->id));
    }

    public function test_key_used_in_another_tenant_is_a_conflict(): void
    {
        $foreign = ResellerWallet::factory()->create(['balance' => 0]);
        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($foreign->id, '1000', 'kunci-global'), $foreign->tenant_id);

        $this->expectException(IdempotencyConflictException::class);

        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, '1000', 'kunci-global'));
    }

    public function test_wallet_of_another_tenant_is_not_found(): void
    {
        $foreign = ResellerWallet::factory()->create(['tenant_id' => Tenant::factory(), 'balance' => 1000]);

        $this->expectException(WalletNotFoundException::class);

        $this->asTenant(fn (WalletService $wallets) => $wallets->debit($foreign->id, '100', 'lintas-tenant'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidAmounts(): array
    {
        return ['nol' => ['0'], 'negatif' => ['-100'], 'tiga desimal' => ['10.001'], 'notasi ilmiah' => ['1e3'], 'kosong' => ['']];
    }

    #[DataProvider('invalidAmounts')]
    public function test_invalid_amounts_are_refused(string $amount): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, $amount, 'kunci-x'));
    }

    public function test_empty_idempotency_key_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, '100', '  '));
    }

    public function test_ledger_rows_cannot_be_updated_or_deleted_through_the_model(): void
    {
        $result = $this->asTenant(fn (WalletService $wallets) => $wallets->credit($this->wallet->id, '1000', 'topup-1'));

        app(TenantContext::class)->run($this->wallet->tenant_id, function () use ($result): void {
            $row = WalletTransaction::query()->findOrFail($result->id);

            try {
                $row->update(['amount' => '1']);
                $this->fail('Update seharusnya ditolak.');
            } catch (LedgerIsAppendOnlyException $exception) {
                $this->assertStringContainsString('update tidak diizinkan', $exception->getMessage());
            }

            $this->expectException(LedgerIsAppendOnlyException::class);
            $row->delete();
        });
    }
}
