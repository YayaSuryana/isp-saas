<?php

namespace Tests\Feature\Wallet;

use App\Modules\Wallet\Services\InsufficientBalanceException;
use App\Modules\Wallet\Services\VoucherBatchService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Throwable;

/**
 * 20 voucher batches of one reseller at the same time, in 20 forked
 * processes on real PostgreSQL (S3.3). The balance covers only 7 batches.
 * Same setup as WalletConcurrencyTest: committed data, shared start signal,
 * own process, tables emptied afterwards.
 */
#[Group('concurrency')]
#[RequiresPhpExtension('pcntl')]
#[RequiresPhpExtension('posix')]
class VoucherBatchConcurrencyTest extends VoucherTestCase
{
    use DatabaseTruncation;

    private const PROCESSES = 20;

    private const QTY = 10;

    private const START_BALANCE = '280000.00';

    private string $workDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDirectory = sys_get_temp_dir().'/voucher-concurrency-'.getmypid();
        File::deleteDirectory($this->workDirectory);
        File::ensureDirectoryExists($this->workDirectory);
    }

    /**
     * DatabaseTruncation only empties tables before a test; committed rows
     * would otherwise leak into later RefreshDatabase tests.
     */
    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDirectory);
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_twenty_parallel_batches_never_overdraw(): void
    {
        $this->createReseller(self::START_BALANCE);

        $outcomes = $this->generateInParallel();

        $succeeded = count(array_filter($outcomes, fn (string $outcome) => $outcome === 'ok'));
        $refused = count(array_filter($outcomes, fn (string $outcome) => $outcome === 'insufficient'));
        $errors = array_values(array_filter($outcomes, fn (string $outcome) => ! in_array($outcome, ['ok', 'insufficient'], true)));

        $finalBalance = (string) DB::table('reseller_wallets')->where('id', $this->wallet->id)->value('balance');
        $debited = bcadd((string) DB::table('wallet_transactions')->where('wallet_id', $this->wallet->id)->where('type', 'debit')->sum('amount'), '0', 2);

        $this->assertCount(self::PROCESSES, $outcomes, 'Setiap proses harus melaporkan hasilnya.');
        $this->assertSame([], $errors, 'Tidak boleh ada galat selain saldo kurang.');
        $this->assertGreaterThanOrEqual(0, bccomp($finalBalance, '0', 2), 'Saldo akhir tidak boleh negatif.');
        $this->assertSame(bcsub(self::START_BALANCE, $finalBalance, 2), $debited, 'Total debit harus sama dengan saldo awal dikurangi saldo akhir.');
        $this->assertSame(7, $succeeded, 'Saldo Rp280.000 cukup untuk tepat 7 batch Rp40.000.');
        $this->assertSame(13, $refused);
        $this->assertSame('0.00', bcadd($finalBalance, '0', 2));

        $this->assertSame($succeeded, DB::table('voucher_batches')->count(), 'Batch yang gagal tidak boleh meninggalkan baris.');
        $this->assertSame($succeeded * self::QTY, DB::table('vouchers')->count(), 'Batch yang gagal tidak boleh meninggalkan voucher.');
        $this->assertSame($succeeded * self::QTY, DB::table('vouchers')->distinct()->count('username'));
        $this->assertSame(0, DB::table('voucher_batches as b')
            ->leftJoin('wallet_transactions as t', fn ($join) => $join->on('t.reference_id', '=', 'b.id')->where('t.type', 'debit'))
            ->whereNull('t.id')->count(), 'Setiap batch punya tepat satu debit.');

        $this->assertSame(0, Artisan::call('wallet:reconcile'), Artisan::output());
    }

    /**
     * @return list<string> ok, insufficient, or "error: …" per process
     */
    private function generateInParallel(): array
    {
        $startSignal = $this->workDirectory.'/start';
        DB::disconnect();
        $children = [];

        for ($process = 0; $process < self::PROCESSES; $process++) {
            $pid = pcntl_fork();

            if ($pid === -1) {
                $this->fail('pcntl_fork gagal.');
            }

            if ($pid === 0) {
                $this->runChild($process, $startSignal);
            }

            $children[] = $pid;
        }

        touch($startSignal);

        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
        }

        DB::reconnect();

        return array_map(
            fn (int $process): string => (string) @file_get_contents("{$this->workDirectory}/{$process}.result"),
            range(0, self::PROCESSES - 1),
        );
    }

    private function runChild(int $process, string $startSignal): never
    {
        $outcome = 'error: tidak selesai';

        try {
            DB::purge();
            app(TenantContext::class)->set($this->profile->tenant_id);
            DB::connection()->getPdo();

            $deadline = microtime(true) + 30;
            while (! file_exists($startSignal) && microtime(true) < $deadline) {
                usleep(500);
            }

            app(VoucherBatchService::class)->generate($this->reseller->id, $this->profile->id, self::QTY, "batch-paralel-{$process}");
            $outcome = 'ok';
        } catch (InsufficientBalanceException) {
            $outcome = 'insufficient';
        } catch (Throwable $exception) {
            $outcome = 'error: '.$exception::class.': '.$exception->getMessage();
        } finally {
            file_put_contents("{$this->workDirectory}/{$process}.result", $outcome);
            posix_kill(posix_getpid(), SIGKILL);
        }

        exit(1);
    }
}
