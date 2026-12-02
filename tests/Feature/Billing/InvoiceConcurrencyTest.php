<?php

namespace Tests\Feature\Billing;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\InternetService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;
use Throwable;

/**
 * Eight processes create the same month's invoices at the same moment, as
 * when a queue worker retries while the scheduler starts again. The unique
 * index and the numbering lock leave exactly one invoice per service and
 * contiguous numbers. Same forking approach as WalletConcurrencyTest
 * (decision WLT-E): committed data, own connection per child.
 */
#[Group('concurrency')]
#[RequiresPhpExtension('pcntl')]
#[RequiresPhpExtension('posix')]
class InvoiceConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    private const PROCESSES = 8;

    private const SERVICES = 12;

    private string $workDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDirectory = sys_get_temp_dir().'/invoice-concurrency-'.getmypid();
        File::deleteDirectory($this->workDirectory);
        File::ensureDirectoryExists($this->workDirectory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDirectory);
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_parallel_runs_create_each_invoice_once_with_contiguous_numbers(): void
    {
        $tenant = Tenant::factory()->create();
        $package = BillingPackage::factory()->create(['tenant_id' => $tenant->id, 'price' => 120000, 'tax_percentage' => 11]);
        InternetService::factory()->count(self::SERVICES)->create([
            'tenant_id' => $tenant->id, 'billing_package_id' => $package->id, 'status' => 'active', 'installed_at' => '2026-10-01 01:00:00',
        ]);
        $now = CarbonImmutable::parse('2027-01-01 00:20', 'Asia/Jakarta');

        $outcomes = $this->runInParallel($tenant->id, $now);

        $this->assertSame(array_fill(0, self::PROCESSES, 'ok'), $outcomes, 'Tidak boleh ada proses yang gagal.');
        $numbers = DB::table('invoices')->where('tenant_id', $tenant->id)->orderBy('invoice_number')->pluck('invoice_number')->all();
        $this->assertSame(
            array_map(fn (int $n) => sprintf('INV-202701-%05d', $n), range(1, self::SERVICES)),
            $numbers,
            'Satu invoice per layanan, nomor berurut tanpa loncat atau ganda.',
        );
    }

    /**
     * @return list<string>
     */
    private function runInParallel(int $tenantId, CarbonImmutable $now): array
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
                $this->runChild($process, $tenantId, $now, $startSignal);
            }
            $children[] = $pid;
        }

        touch($startSignal);
        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
        }
        DB::reconnect();

        return array_map(fn (int $process): string => (string) @file_get_contents("{$this->workDirectory}/{$process}.result"), range(0, self::PROCESSES - 1));
    }

    private function runChild(int $process, int $tenantId, CarbonImmutable $now, string $startSignal): never
    {
        $outcome = 'error: tidak selesai';

        try {
            DB::purge();
            DB::connection()->getPdo();

            $deadline = microtime(true) + 30;
            while (! file_exists($startSignal) && microtime(true) < $deadline) {
                usleep(500);
            }

            app(BillingService::class)->generateInvoices($tenantId, $now);
            $outcome = 'ok';
        } catch (Throwable $exception) {
            $outcome = 'error: '.$exception::class.': '.$exception->getMessage();
        } finally {
            file_put_contents("{$this->workDirectory}/{$process}.result", $outcome);
            posix_kill(posix_getpid(), SIGKILL);
        }

        exit(1);
    }
}
