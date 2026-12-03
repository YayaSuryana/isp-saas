<?php

namespace Tests\Feature\Reporting;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingExports;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use App\Modules\Reporting\Models\Export;
use App\Modules\Reporting\Services\ExportService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;

/**
 * Exports through the queue (decisions EXP-A to EXP-E): only the asking
 * user's tenant and branch, status, signed download, retention. Uses the
 * database queue and a real worker (queue:work); jobs queued by the
 * fixture (RADIUS sync of new services) are cleared first.
 */
class ExportTest extends FinanceTestCase
{
    private Tenant $other;

    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        Storage::fake(ExportService::DISK);
        $this->seedFinance();
        $this->other = $this->otherTenant();
        $this->otherUser = $this->userWithRole(SystemRole::Keuangan, $this->other);
        DB::table('jobs')->delete();
    }

    /**
     * Another tenant with the same invoice numbers and a customer named
     * RAHASIA, paid in December too.
     */
    private function otherTenant(): Tenant
    {
        $tenant = $this->makeTenant(['name' => 'ISP Lain']);
        $branch = $this->branch([], $tenant);
        $area = Area::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id]);
        $router = Router::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'area_id' => $area->id]);
        $profile = RouterProfile::factory()->create(['tenant_id' => $tenant->id, 'router_id' => $router->id]);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'area_id' => $area->id, 'name' => 'RAHASIA Tenant Lain', 'code' => 'CUST-00001']);
        $service = InternetService::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'router_id' => $router->id, 'profile_id' => $profile->id]);
        $invoice = Invoice::factory()->create([
            'tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'internet_service_id' => $service->id, 'invoice_number' => 'INV-202612-00001',
            'period_year' => 2026, 'period_month' => 12, 'total' => '777000', 'status' => 'paid', 'due_date' => '2026-12-10', 'paid_at' => now(),
        ]);
        DB::table('payments')->insert([
            'tenant_id' => $tenant->id, 'invoice_id' => $invoice->id, 'amount' => '777000', 'payment_method' => 'cash', 'gateway' => 'manual',
            'reference_number' => 'RAHASIA-1', 'status' => 'success', 'paid_at' => now()->subDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $tenant;
    }

    private function work(): void
    {
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--queue' => 'default']);
    }

    private function exportOf(int $userId): Export
    {
        return app(TenantContext::class)->run($this->tenant->id, fn () => Export::query()->where('user_id', $userId)->latest('id')->firstOrFail());
    }

    /**
     * @return list<list<string>>
     */
    private function csv(Export $export): array
    {
        $content = Storage::disk(ExportService::DISK)->get($export->file_path);
        $this->assertStringStartsWith("\u{FEFF}", $content, 'BOM UTF-8 untuk Excel.');

        return array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), array_values(array_filter(explode("\n", substr($content, 3)))));
    }

    public function test_a_csv_export_runs_in_the_worker_and_holds_only_the_tenants_rows(): void
    {
        $user = $this->userWithRole(SystemRole::Keuangan);
        $this->signIn($user);

        $this->post(route('exports.store'), ['type' => 'invoices', 'format' => 'csv', 'period' => '2026-12'])
            ->assertRedirect(route('exports.index'))
            ->assertSessionHas('status', 'Daftar tagihan (CSV) masuk antrean dan diproses di latar belakang. Tautan unduh muncul di sini setelah selesai.');

        $export = $this->exportOf($user->id);
        $this->assertSame(['queued', null], [$export->status, $export->file_path], 'Request web tidak memproses ekspor.');
        $this->get(route('exports.index'))->assertSeeText('Dalam antrean')->assertSee('data-isp-export-poll', false);

        $this->work();

        $export->refresh();
        $this->assertSame(['done', 3], [$export->status, $export->row_count]);
        $rows = $this->csv($export);
        $this->assertSame(['No. invoice', 'Kode pelanggan', 'Nama pelanggan', 'Paket', 'Periode', 'Subtotal', 'PPN', 'Denda', 'Diskon', 'Total', 'Terbayar', 'Sisa', 'Jatuh tempo', 'Status', 'Tanggal lunas'], $rows[0]);
        $this->assertSame([
            ['INV-202612-00001', 'Ani Lestari', '100000.00', '100000.00', '0.00', 'Lunas', '2026-12-05'],
            ['INV-202612-00002', 'Bayu Pratama', '200000.00', '50000.00', '150000.00', 'Terlambat', ''],
            ['INV-202612-00003', 'Citra Dewi', '300000.00', '0.00', '300000.00', 'Terlambat', ''],
        ], array_map(fn (array $row): array => [$row[0], $row[2], $row[9], $row[10], $row[11], $row[13], $row[14]], array_slice($rows, 1)));
        $this->assertStringNotContainsString('RAHASIA', Storage::disk(ExportService::DISK)->get($export->file_path));

        $this->get(route('exports.index'))->assertSeeText('Siap diunduh')->assertSeeText('Unduh')->assertDontSee('data-isp-export-poll', false);
    }

    public function test_xlsx_and_pdf_exports_hold_only_the_tenant_and_branch_of_the_user(): void
    {
        $captured = [];
        View::composer('reporting::exports.table-pdf', function ($view) use (&$captured): void {
            $captured = $view->getData()['rows'];
        });

        $branchUser = $this->adminOf($this->branchA);
        $this->signIn($branchUser);
        $this->post(route('exports.store'), ['type' => 'payments', 'format' => 'xlsx', 'period' => '2026-12'])->assertRedirect();
        $this->work();
        $xlsx = $this->exportOf($branchUser->id);

        $reader = new XlsxReader;
        $reader->open(Storage::disk(ExportService::DISK)->path($xlsx->file_path));
        $values = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $values[] = $row->toArray();
            }
        }
        $reader->close();

        $this->assertSame(['Waktu bayar', 'No. invoice', 'Kode pelanggan', 'Nama pelanggan', 'Paket', 'Metode', 'Referensi', 'Nominal'], $values[0]);
        $this->assertSame([['INV-202612-00001', 'Ani Lestari', 100000], ['INV-202612-00002', 'Bayu Pratama', 50000]], array_map(fn ($row) => [$row[1], $row[3], $row[7]], array_slice($values, 1)), 'Nominal berupa angka; hanya cabang A, tanpa tenant lain.');
        $this->assertSame('2026-12-05 08:00', $values[1][0], 'Waktu dalam zona tagihan tenant.');

        $this->post(route('exports.store'), ['type' => 'invoices', 'format' => 'pdf', 'period' => '2026-12'])->assertRedirect();
        $this->work();
        $pdf = $this->exportOf($branchUser->id);
        $this->assertSame(['done', 2], [$pdf->status, $pdf->row_count]);
        $this->assertStringStartsWith('%PDF-', Storage::disk(ExportService::DISK)->get($pdf->file_path));
        $this->assertSame(['INV-202612-00001', 'INV-202612-00002'], array_column($captured, 0), 'PDF: cabang A saja, tanpa tenant lain.');
    }

    public function test_the_finance_summary_pdf(): void
    {
        $user = $this->userWithRole(SystemRole::Eksekutif);
        $this->signIn($user);
        $summary = null;
        View::composer('reporting::exports.summary-pdf', function ($view) use (&$summary): void {
            $summary = $view->getData()['summary'];
        });

        $this->post(route('exports.store'), ['type' => 'finance_summary', 'format' => 'pdf', 'period' => '2026-12'])->assertRedirect();
        $this->work();

        $this->assertSame('done', $this->exportOf($user->id)->status);
        $this->assertSame('190000.00', $summary['revenue']);
        $this->post(route('exports.store'), ['type' => 'finance_summary', 'format' => 'csv'])
            ->assertSessionHasErrors(['export' => 'Laporan ringkas keuangan tidak tersedia dalam format CSV.']);
    }

    public function test_pdf_is_refused_above_the_row_limit(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->app->instance(BillingExports::class, new class extends BillingExports
        {
            public function __construct() {}

            public function invoiceCount(array $filters): int
            {
                return 2001;
            }
        });

        $this->post(route('exports.store'), ['type' => 'invoices', 'format' => 'pdf', 'period' => '2026-12'])
            ->assertSessionHasErrors(['export' => 'PDF dibatasi 2.000 baris, data ini 2.001 baris. Pakai CSV atau Excel.']);
        $this->assertSame(0, DB::table('exports')->count());
    }

    public function test_the_download_link_is_signed_expires_and_belongs_to_the_requester(): void
    {
        $owner = $this->userWithRole(SystemRole::Keuangan);
        $this->signIn($owner);
        $this->post(route('exports.store'), ['type' => 'payments', 'format' => 'csv', 'period' => '2026-12']);
        $this->work();
        $export = $this->exportOf($owner->id);
        $url = app(TenantContext::class)->run($this->tenant->id, fn () => app(ExportService::class)->downloadUrl($export));

        $download = $this->get($url)->assertOk()->assertDownload("payments-2026-12-{$export->id}.csv");
        $this->assertStringContainsString('INV-202612-00002', $download->streamedContent());
        $this->assertStringNotContainsString('RAHASIA', $download->streamedContent(), 'Pembayaran tenant lain di bulan yang sama tidak ikut.');

        $this->get(route('exports.download', $export))->assertForbidden();
        $this->get($url.'x')->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->get($url)->assertForbidden();
        $this->signIn($this->otherUser);
        $this->get($url)->assertNotFound();

        $this->signIn($owner);
        $this->travel(ExportService::LINK_MINUTES + 1)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_access_follows_reporting_export_and_the_module_permission(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('exports.index'))->assertForbidden();
        $this->post(route('exports.store'), ['type' => 'invoices', 'format' => 'csv'])->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->get(route('billing.index', ['period' => '2026-12']))->assertSeeText('Export CSV/Excel');
        $this->get(route('dashboard'))->assertSeeText('Export Laporan (Excel/PDF)');
    }

    public function test_a_failing_export_is_retried_then_marked_failed_with_an_alert(): void
    {
        Log::spy();
        $user = $this->userWithRole(SystemRole::Keuangan);
        $this->signIn($user);
        $this->post(route('exports.store'), ['type' => 'invoices', 'format' => 'csv', 'period' => '2026-12']);
        $this->app->instance(BillingExports::class, new class extends BillingExports
        {
            public function __construct() {}

            public function invoiceColumns(): array
            {
                throw new RuntimeException('Disk penuh.');
            }
        });

        $this->work();
        $this->assertSame(['queued', 'Disk penuh.'], [$this->exportOf($user->id)->status, $this->exportOf($user->id)->error], 'Percobaan pertama gagal: menunggu retry.');
        $this->travel(31)->seconds();
        $this->work();

        $this->assertSame('failed', $this->exportOf($user->id)->status);
        $this->assertSame(1, DB::table('system_alerts')->where('dedup_key', "export:{$this->exportOf($user->id)->id}")->count());
        $this->get(route('exports.index'))->assertSeeText('Gagal')->assertSeeText('Disk penuh.');
    }

    public function test_old_files_are_removed_after_the_retention_period(): void
    {
        $user = $this->userWithRole(SystemRole::Keuangan);
        $this->signIn($user);
        $this->post(route('exports.store'), ['type' => 'payments', 'format' => 'csv', 'period' => '2026-12']);
        $this->work();
        $export = $this->exportOf($user->id);

        $this->travel(ExportService::RETENTION_DAYS)->days();
        Artisan::call('reporting:prune-exports');
        $this->assertTrue(Storage::disk(ExportService::DISK)->exists($export->file_path));

        $this->travel(1)->days();
        Artisan::call('reporting:prune-exports');
        Storage::disk(ExportService::DISK)->assertMissing($export->file_path);
        $this->assertSame(['expired', null], [$export->refresh()->status, $export->file_path]);
    }
}
