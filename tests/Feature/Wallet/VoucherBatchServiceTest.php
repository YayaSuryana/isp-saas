<?php

namespace Tests\Feature\Wallet;

use App\Modules\Customer\Models\InternetService;
use App\Modules\Wallet\Jobs\GenerateVoucherBatch;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\Voucher;
use App\Modules\Wallet\Services\InsufficientBalanceException;
use App\Modules\Wallet\Services\VoucherBatchException;
use App\Modules\Wallet\Services\VoucherBatchService;
use App\Modules\Wallet\Services\VoucherBatchStatus;
use App\Modules\Wallet\Services\VoucherCredentials;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * VoucherBatchService (S3.3): price, atomic debit + vouchers, idempotent
 * request id, readable unique credentials, queue with progress.
 */
class VoucherBatchServiceTest extends VoucherTestCase
{
    use RefreshDatabase;

    private function service(): VoucherBatchService
    {
        return app(VoucherBatchService::class);
    }

    private function balance(): string
    {
        return (string) DB::table('reseller_wallets')->where('id', $this->wallet->id)->value('balance');
    }

    public function test_batch_debits_qty_times_reseller_price_and_creates_vouchers(): void
    {
        $this->createReseller('150000');

        $result = $this->asTenant(fn () => $this->service()->generate($this->reseller->id, $this->profile->id, 25, 'req-1'));

        $this->assertSame('100000.00', $result->totalPrice);
        $this->assertFalse($result->replayed);
        $this->assertSame('50000.00', $this->balance());
        $this->assertDatabaseHas('voucher_batches', ['id' => $result->batchId, 'user_id' => $this->reseller->id, 'qty' => 25, 'total_price' => '100000.00']);

        $debit = DB::table('wallet_transactions')->where('idempotency_key', 'voucher-batch:req-1')->first();
        $this->assertSame('debit', $debit->type);
        $this->assertSame('100000.00', $debit->amount);
        $this->assertSame($result->batchId, (int) $debit->reference_id);
        $this->assertSame('App\Modules\Wallet\Models\VoucherBatch', $debit->reference_type);

        $vouchers = DB::table('vouchers')->where('batch_id', $result->batchId)->get();
        $this->assertCount(25, $vouchers);
        $this->assertSame(25, $vouchers->pluck('username')->unique()->count());

        foreach ($vouchers as $voucher) {
            $this->assertTrue(VoucherCredentials::isVoucherUsername($voucher->username), $voucher->username);
            $this->assertMatchesRegularExpression('/^['.VoucherCredentials::ALPHABET.']{6}$/', $voucher->password);
            $this->assertSame('unused', $voucher->status);
            $this->assertNull($voucher->used_at);
        }

        $this->assertSame(0, Artisan::call('wallet:reconcile'));
    }

    public function test_insufficient_balance_creates_nothing(): void
    {
        $this->createReseller('99999.99');

        try {
            $this->asTenant(fn () => $this->service()->generate($this->reseller->id, $this->profile->id, 25, 'req-kurang'));
            $this->fail('Batch seharusnya gagal karena saldo kurang.');
        } catch (InsufficientBalanceException $exception) {
            $this->assertSame('Saldo wallet tidak cukup: saldo Rp99.999,99, debit Rp100.000,00.', $exception->getMessage());
        }

        $this->assertSame(0, DB::table('voucher_batches')->count());
        $this->assertSame(0, DB::table('vouchers')->count());
        $this->assertSame(1, DB::table('wallet_transactions')->count());
        $this->assertSame('99999.99', $this->balance());
    }

    public function test_same_request_id_is_processed_once(): void
    {
        $this->createReseller('100000');

        $first = $this->asTenant(fn () => $this->service()->generate($this->reseller->id, $this->profile->id, 10, 'req-ulang'));
        $again = $this->asTenant(fn () => $this->service()->generate($this->reseller->id, $this->profile->id, 10, 'req-ulang'));

        $this->assertTrue($again->replayed);
        $this->assertSame($first->batchId, $again->batchId);
        $this->assertSame(1, DB::table('voucher_batches')->count());
        $this->assertSame(10, DB::table('vouchers')->count());
        $this->assertSame('60000.00', $this->balance());
    }

    /**
     * @return array<string, array{int}>
     */
    public static function invalidQuantities(): array
    {
        return ['nol' => [0], 'negatif' => [-5], 'di atas batas' => [VoucherBatchService::MAX_QTY + 1]];
    }

    #[DataProvider('invalidQuantities')]
    public function test_quantity_must_be_within_limits(int $qty): void
    {
        $this->createReseller('100000');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Jumlah voucher harus 1 sampai 1000.');

        $this->asTenant(fn () => $this->service()->generate($this->reseller->id, $this->profile->id, $qty, 'req-qty'));
    }

    public function test_reseller_without_wallet_and_foreign_profile_are_refused(): void
    {
        $this->createReseller('100000');
        $foreignProfile = HotspotProfile::factory()->create();

        try {
            $this->asTenant(fn () => $this->service()->generate($this->reseller->id, $foreignProfile->id, 1, 'req-asing'));
            $this->fail('Profil tenant lain seharusnya tidak ditemukan.');
        } catch (VoucherBatchException $exception) {
            $this->assertStringContainsString('Profil hotspot', $exception->getMessage());
        }

        $this->expectExceptionObject(VoucherBatchException::resellerHasNoWallet(999999));
        $this->asTenant(fn () => $this->service()->generate(999999, $this->profile->id, 1, 'req-tanpa-wallet'));
    }

    public function test_usernames_taken_by_vouchers_or_services_are_replaced(): void
    {
        $this->createReseller('100000');
        Voucher::factory()->create(['tenant_id' => $this->profile->tenant_id, 'username' => 'vaaaaaaa']);
        InternetService::factory()->create(['username' => 'vbbbbbbb']);

        app()->instance(VoucherCredentials::class, new class extends VoucherCredentials
        {
            /** @var list<string> */
            private array $usernames = ['vaaaaaaa', 'vbbbbbbb', 'vccccccc', 'vaaaaaaa', 'vddddddd'];

            public function username(): string
            {
                return array_shift($this->usernames) ?? parent::username();
            }
        });

        $result = $this->asTenant(fn () => $this->service()->generate($this->reseller->id, $this->profile->id, 2, 'req-bentrok'));

        $this->assertEqualsCanonicalizing(['vccccccc', 'vddddddd'], DB::table('vouchers')->where('batch_id', $result->batchId)->pluck('username')->all());
    }

    public function test_progress_is_reported_per_chunk(): void
    {
        $this->createReseller('1000000');
        $steps = [];

        $record = function (int $generated, int $total) use (&$steps): void {
            $steps[] = "{$generated}/{$total}";
        };

        $this->asTenant(fn () => $this->service()->generate($this->reseller->id, $this->profile->id, 250, 'req-progres', $record));

        $this->assertSame(['100/250', '200/250', '250/250'], $steps);
    }

    public function test_large_batch_runs_through_the_queue_with_progress(): void
    {
        $this->createReseller('2000000');

        $requestId = $this->asTenant(fn () => $this->service()->request($this->reseller->id, $this->profile->id, 500));

        $progress = $this->service()->progress($requestId);
        $this->assertSame(VoucherBatchStatus::Done, $progress->status);
        $this->assertSame(500, $progress->generated);
        $this->assertSame(100, $progress->percent());
        $this->assertSame(500, DB::table('vouchers')->where('batch_id', $progress->batchId)->count());
        $this->assertSame('0.00', $this->balance());
    }

    public function test_request_is_queued_and_reports_failure_when_balance_ran_out(): void
    {
        $this->createReseller('40000');
        Queue::fake();

        $requestId = $this->asTenant(fn () => $this->service()->request($this->reseller->id, $this->profile->id, 10));

        $this->assertSame(VoucherBatchStatus::Queued, $this->service()->progress($requestId)->status);
        Queue::assertPushed(GenerateVoucherBatch::class, fn (GenerateVoucherBatch $job) => $job->requestId === $requestId && $job->qty === 10);

        $this->asTenant(fn () => app(WalletService::class)->debit($this->wallet->id, '1', 'belanja-lain'));
        app()->call([Queue::pushedJobs()[GenerateVoucherBatch::class][0]['job'], 'handle']);

        $progress = $this->service()->progress($requestId);
        $this->assertSame(VoucherBatchStatus::Failed, $progress->status);
        $this->assertStringStartsWith('Saldo wallet tidak cukup', $progress->error);
        $this->assertSame(0, DB::table('voucher_batches')->count());
    }

    public function test_request_refuses_insufficient_balance_before_queueing(): void
    {
        $this->createReseller('39999');
        Queue::fake();

        $this->expectException(InsufficientBalanceException::class);

        try {
            $this->asTenant(fn () => $this->service()->request($this->reseller->id, $this->profile->id, 10, 'req-awal'));
        } finally {
            Queue::assertNothingPushed();
            $this->assertNull($this->service()->progress('req-awal'));
        }
    }
}
