<?php

namespace Tests\Feature\Reporting;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Reporting\Models\Export;
use App\Modules\Reporting\Services\ExportService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Brief: exporting 50 000 rows never makes a web request take 2 seconds or
 * more. The request only queues the export; the worker (database queue,
 * real queue:work) writes the file in chunks. Durations and the worker's
 * peak memory are printed for docs/performa.md.
 */
class ExportPerformanceTest extends FinanceTestCase
{
    private const ROWS = 50000;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        Storage::fake(ExportService::DISK);
        $this->seedFinance();
        $this->seedBulkInvoices();
        DB::table('jobs')->delete();
    }

    /**
     * 49 997 more December invoices in branch A (50 000 with the fixture's
     * three), one customer and service each, straight in SQL.
     */
    private function seedBulkInvoices(): void
    {
        $count = self::ROWS - 3;
        $tenant = $this->tenant->id;

        DB::statement(<<<'SQL'
            insert into customers (tenant_id, code, branch_id, area_id, name, status, created_at, updated_at)
            select ?, 'BULK-' || n, ?, ?, 'Pelanggan Massal ' || n, 'active', now(), now() from generate_series(1, ?) as n
            SQL, [$tenant, $this->branchA->id, $this->areaA->id, $count]);
        DB::statement(<<<'SQL'
            insert into internet_services (tenant_id, code, customer_id, router_id, profile_id, billing_package_id, service_type, username, password, billing_cycle, status, created_at, updated_at)
            select ?, 'SVB-' || c.id, c.id, ?, ?, ?, 'pppoe', 'bulk' || c.id, 'rahasia', 'monthly', 'active', now(), now()
            from customers c where c.tenant_id = ? and c.code like 'BULK-%'
            SQL, [$tenant, $this->router->id, $this->profile->id, $this->package->id, $tenant]);
        DB::statement(<<<'SQL'
            insert into invoices (tenant_id, customer_id, internet_service_id, invoice_number, period_month, period_year, period_start, period_end,
                subtotal, tax, discount, penalty, total, status, due_date, created_at, updated_at)
            select ?, s.customer_id, s.id, 'INV-BULK-' || s.id, 12, 2026, '2026-12-01', '2026-12-31', 120000, 13200, 0, 0, 133200,
                case when s.id % 3 = 0 then 'paid' else 'unpaid' end, '2026-12-10', now(), now()
            from internet_services s where s.tenant_id = ? and s.code like 'SVB-%'
            SQL, [$tenant, $tenant]);
        DB::statement('analyze customers');
        DB::statement('analyze internet_services');
        DB::statement('analyze invoices');
    }

    /**
     * @return array{0: mixed, 1: float}
     */
    private function timed(callable $callback): array
    {
        $started = hrtime(true);
        $result = $callback();

        return [$result, (hrtime(true) - $started) / 1e9];
    }

    private function latestExport(): Export
    {
        return app(TenantContext::class)->run($this->tenant->id, fn () => Export::query()->latest('id')->firstOrFail());
    }

    public function test_a_50000_row_export_never_holds_up_a_web_request(): void
    {
        $this->assertSame(self::ROWS, DB::table('invoices')->where('tenant_id', $this->tenant->id)->where('period_year', 2026)->where('period_month', 12)->count());
        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $report = [];

        foreach (['csv', 'xlsx'] as $format) {
            [$response, $seconds] = $this->timed(fn () => $this->post(route('exports.store'), ['type' => 'invoices', 'format' => $format, 'period' => '2026-12']));
            $response->assertRedirect(route('exports.index'));
            $this->assertLessThan(2.0, $seconds, "Permintaan ekspor {$format}.");
            $this->assertSame('queued', $this->latestExport()->status);
            $report[] = sprintf('POST ekspor %s: %.3f s', $format, $seconds);

            foreach (['exports.index' => [], 'billing.index' => ['period' => '2026-12'], 'dashboard' => []] as $route => $query) {
                [$page, $pageSeconds] = $this->timed(fn () => $this->get(route($route, $query)));
                $page->assertOk();
                $this->assertLessThan(2.0, $pageSeconds, "{$route} dengan 50.000 tagihan dan ekspor dalam antrean.");
                $report[] = sprintf('GET %s: %.3f s', $route, $pageSeconds);
            }

            memory_reset_peak_usage();
            $base = memory_get_usage();
            [, $workerSeconds] = $this->timed(fn () => Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--queue' => 'default']));
            $peak = (memory_get_peak_usage() - $base) / 1048576;

            $export = $this->latestExport();
            $this->assertSame(['done', self::ROWS], [$export->status, $export->row_count]);
            $report[] = sprintf('Worker %s: %.1f s, tambahan memori puncak %.1f MB, berkas %.1f MB', $format, $workerSeconds, $peak, Storage::disk(ExportService::DISK)->size($export->file_path) / 1048576);
            $this->assertLessThan(128, $peak, 'Ditulis per chunk, bukan dimuat semua.');
        }

        $lines = substr_count(Storage::disk(ExportService::DISK)->get("exports/{$this->tenant->id}/".($export->id - 1).'.csv'), "\n");
        $this->assertSame(self::ROWS + 1, $lines, 'Judul + 50.000 baris.');

        fwrite(STDERR, "\nEkspor 50.000 baris:\n  ".implode("\n  ", $report)."\n");
    }
}
