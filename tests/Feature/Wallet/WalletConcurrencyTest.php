<?php

namespace Tests\Feature\Wallet;

use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Services\InsufficientBalanceException;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

/**
 * 100 parallel debits on a limited balance, in 100 separate processes on
 * real PostgreSQL (docs/_sumber/arsitektur.md Tabel 5, Integritas; S2.9).
 *
 * The data is committed (DatabaseTruncation, not RefreshDatabase) because
 * other processes cannot see an open test transaction. Laravel boots once;
 * each child is forked (decision WLT-E), opens its own connection, waits for
 * a shared start signal, debits once, writes its outcome to a file, and kills
 * itself so PHPUnit's shutdown never runs in a child.
 *
 * Runs in its own PHP process so the forks copy a small parent, not the
 * whole suite (decision D9).
 *
 * Without lockForUpdate the balance still never goes negative (CHECK
 * constraint), but concurrent read-modify-write loses updates: more debits
 * are recorded than the balance lost. The ledger assertions and
 * wallet:reconcile catch that.
 */
#[Group('concurrency')]
#[RequiresPhpExtension('pcntl')]
#[RequiresPhpExtension('posix')]
class WalletConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    private const PROCESSES = 100;

    private const START_BALANCE = '5000.00';

    private const DEBIT = '100.00';

    private string $workDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDirectory = sys_get_temp_dir().'/wallet-concurrency-'.getmypid();
        File::deleteDirectory($this->workDirectory);
        File::ensureDirectoryExists($this->workDirectory);
    }

    /**
     * DatabaseTruncation only empties tables before a test; the rows
     * committed here would otherwise leak into later RefreshDatabase tests.
     */
    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDirectory);
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_hundred_parallel_debits_never_overdraw_and_ledger_reconciles(): void
    {
        $wallet = ResellerWallet::factory()->create(['balance' => 0]);
        app(TenantContext::class)->run($wallet->tenant_id, fn () => app(WalletService::class)->credit($wallet->id, self::START_BALANCE, 'setoran-awal'));

        $outcomes = $this->debitInParallel($wallet->id, $wallet->tenant_id);

        $succeeded = count(array_filter($outcomes, fn (string $outcome) => $outcome === 'ok'));
        $refused = count(array_filter($outcomes, fn (string $outcome) => $outcome === 'insufficient'));
        $errors = array_values(array_filter($outcomes, fn (string $outcome) => ! in_array($outcome, ['ok', 'insufficient'], true)));

        $finalBalance = (string) DB::table('reseller_wallets')->where('id', $wallet->id)->value('balance');
        $debitedInLedger = (string) DB::table('wallet_transactions')->where('wallet_id', $wallet->id)->where('type', 'debit')->sum('amount');
        $debitRows = DB::table('wallet_transactions')->where('wallet_id', $wallet->id)->where('type', 'debit')->count();

        $this->assertCount(self::PROCESSES, $outcomes, 'Setiap proses harus melaporkan hasilnya.');
        $this->assertSame([], $errors, 'Tidak boleh ada galat selain saldo kurang.');
        $this->assertGreaterThanOrEqual(0, bccomp($finalBalance, '0', 2), 'Saldo akhir tidak boleh negatif.');
        $this->assertSame(bcsub(self::START_BALANCE, $finalBalance, 2), bcadd($debitedInLedger, '0', 2), 'Total debit di ledger harus sama dengan saldo awal dikurangi saldo akhir.');
        $this->assertSame($succeeded, $debitRows, 'Setiap debit yang berhasil tercatat tepat satu baris.');
        $this->assertSame(bcmul((string) $succeeded, self::DEBIT, 2), bcadd($debitedInLedger, '0', 2));
        $this->assertSame(50, $succeeded, 'Saldo Rp5.000 cukup untuk tepat 50 debit Rp100.');
        $this->assertSame(50, $refused);
        $this->assertSame('0.00', bcadd($finalBalance, '0', 2));

        $this->assertSame(0, Artisan::call('wallet:reconcile'), Artisan::output());
    }

    /**
     * @return list<string> one outcome per process: ok, insufficient, or "error: …"
     */
    private function debitInParallel(int $walletId, int $tenantId): array
    {
        $startSignal = $this->workDirectory.'/start';

        // Children must not share the parent's socket; each opens its own.
        DB::disconnect();

        $children = [];

        for ($process = 0; $process < self::PROCESSES; $process++) {
            $pid = pcntl_fork();

            if ($pid === -1) {
                $this->fail('pcntl_fork gagal.');
            }

            if ($pid === 0) {
                $this->runChild($process, $walletId, $tenantId, $startSignal);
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

    /**
     * Runs in the forked child and never returns.
     */
    private function runChild(int $process, int $walletId, int $tenantId, string $startSignal): never
    {
        $outcome = 'error: tidak selesai';

        try {
            DB::purge();
            app(TenantContext::class)->set($tenantId);
            DB::connection()->getPdo();

            $deadline = microtime(true) + 30;
            while (! file_exists($startSignal) && microtime(true) < $deadline) {
                usleep(500);
            }

            app(WalletService::class)->debit($walletId, self::DEBIT, "debit-paralel-{$process}", "Uji konkurensi {$process}");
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
