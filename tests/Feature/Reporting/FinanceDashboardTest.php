<?php

namespace Tests\Feature\Reporting;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Reporting\Services\FinanceDashboard;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Finance dashboard (admin-dashboard.png, decisions FIN-A to FIN-E) on the
 * FinanceTestCase fixture.
 */
class FinanceDashboardTest extends FinanceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedFinance();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(?int $branchId = null, string $period = '2026-12'): array
    {
        return app(TenantContext::class)->run($this->tenant->id, function () use ($branchId, $period): array {
            app(BranchContext::class)->set($branchId);

            try {
                $dashboard = app(FinanceDashboard::class);

                return $dashboard->summary($dashboard->period($period));
            } finally {
                app(BranchContext::class)->set(null);
            }
        });
    }

    public function test_cards_trend_shares_and_aging_for_the_whole_tenant(): void
    {
        $summary = $this->summary();

        $this->assertSame('190000.00', $summary['revenue'], 'Pembayaran 100.000 + 50.000 dan voucher 40.000; top-up deposit tidak dihitung.');
        $this->assertSame(['package:'.$this->package->id => '100000.00', 'package:'.$this->fifty->id => '50000.00', 'voucher' => '40000.00'], $summary['revenueByService']);
        $this->assertSame(['Home Fiber 20 Mbps', 'Home Fiber 50 Mbps', 'Voucher Hotspot'], array_column($summary['series'], 'label'));
        $this->assertSame(['amount' => '650000.00', 'count' => 3], $summary['unpaid'], 'Sisa A2 150.000 + B1 300.000 + A3 200.000.');
        $this->assertSame('100000.00', $summary['heldBalance']);
        $this->assertSame(['billed' => '600000.00', 'paid' => '150000.00', 'percent' => 25.0, 'invoices' => 3, 'averageDaysToPay' => 4.3], $summary['collectibility'], 'Desember tanpa invoice batal; A1 terbit 1 Des 01:00, lunas 5 Des 08:00 WIB.');
        $this->assertSame([
            'current' => ['amount' => '200000.00', 'customers' => 1],
            'grace' => ['amount' => '300000.00', 'customers' => 1],
            'overdue' => ['amount' => '150000.00', 'customers' => 1],
            'isolated' => 1, 'graceDays' => 3,
        ], $summary['aging']);

        $this->assertCount(12, $summary['months']);
        $this->assertSame(['2026-01', '2026-12'], [$summary['months'][0]['key'], $summary['months'][11]['key']]);
        $this->assertSame('100000.00', $summary['months'][10]['total'], 'November: A0.');
        $this->assertSame('190000.00', $summary['months'][11]['total']);
    }

    public function test_a_branch_user_only_counts_their_branch_and_gets_their_own_cache(): void
    {
        $tenantWide = $this->summary();
        $branchA = $this->summary($this->branchA->id);
        $branchB = $this->summary($this->branchB->id);

        $this->assertSame('190000.00', $tenantWide['revenue']);
        $this->assertSame(['190000.00', ['amount' => '350000.00', 'count' => 2], '75000.00', 50.0], [$branchA['revenue'], $branchA['unpaid'], $branchA['heldBalance'], $branchA['collectibility']['percent']]);
        $this->assertSame(['0.00', ['amount' => '300000.00', 'count' => 1], '0.00', 0.0], [$branchB['revenue'], $branchB['unpaid'], $branchB['heldBalance'], $branchB['collectibility']['percent']]);
        $this->assertSame('0.00', $branchA['aging']['grace']['amount']);
        $this->assertTrue(Cache::has("dashboard:finance:{$this->tenant->id}:{$this->branchA->id}:2026-12:2026-12-14"));
    }

    public function test_figures_are_cached_for_a_short_time(): void
    {
        $this->assertSame('190000.00', $this->summary()['revenue']);
        $this->pay($this->invoices['B1'], '300000', '2026-12-14 09:00', paidInFull: true);

        $this->assertSame('190000.00', $this->summary()['revenue'], 'Masih dari cache.');
        $this->at('2026-12-14 10:01:30');
        $this->assertSame('490000.00', $this->summary()['revenue'], 'Lewat '.FinanceDashboard::CACHE_SECONDS.' detik.');
    }

    public function test_the_page_shows_the_figures_the_period_filter_and_recent_payments(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Keuangan));

        $this->get(route('dashboard'))->assertOk()
            ->assertSeeTextInOrder(['Total Pendapatan Bulan Ini', 'Rp190.000', 'Tagihan', 'Rp650.000', '3 invoice belum lunas', 'Saldo Mengendap Reseller', 'Rp100.000', 'Kolektibilitas Tagihan', '25,0%', 'rerata pelunasan 4,3 hari'])
            ->assertSeeTextInOrder(['Tren Pendapatan Bulanan', 'Home Fiber 20 Mbps', 'Home Fiber 50 Mbps', 'Voucher Hotspot'])
            ->assertSeeTextInOrder(['Distribusi Pendapatan Layanan', 'Home Fiber 20 Mbps', '53%', 'Home Fiber 50 Mbps', '26%', 'Voucher Hotspot', '21%'])
            ->assertSeeTextInOrder(['Lancar', '1 pelanggan', 'Rp200.000', 'Masa tenggang', 'Rp300.000', 'Overdue', '1 layanan diisolir', 'Rp150.000'])
            ->assertSeeTextInOrder(['Aktivitas Transaksi Masuk Terkini', '8 Des 13:30', 'INV-202612-00002', 'Bayu Pratama', 'Home Fiber 50 Mbps', 'Kasir', 'Rp50.000', '5 Des 08:00', 'INV-202612-00001'])
            ->assertDontSeeText('INV-202611-00001', 'Pembayaran November tidak masuk periode Desember.');

        $this->get(route('dashboard', ['period' => '2026-11']))->assertOk()
            ->assertSeeText('Rp100.000')->assertSeeText('INV-202611-00001')->assertDontSeeText('INV-202612-00002');
        $this->get(route('dashboard', ['period' => '2027-05']))->assertOk()->assertSeeText('Desember 2026', 'Periode masa depan dibatasi ke bulan berjalan.');
    }

    public function test_only_billing_viewers_see_finance(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('dashboard'))->assertOk()->assertDontSeeText('Total Pendapatan Bulan Ini')->assertDontSeeText('Rp650.000');

        $this->signIn($this->adminOf($this->branchB));
        $this->get(route('dashboard'))->assertOk()->assertSeeText('Rp300.000')->assertDontSeeText('Bayu Pratama');
    }

    public function test_the_number_of_queries_does_not_grow_with_the_data(): void
    {
        $count = function (): int {
            Cache::flush();
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->summary();
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };

        $before = $count();

        for ($i = 1; $i <= 40; $i++) {
            $service = $this->subscriber("Pelanggan {$i}", sprintf('CUST-%05d', 100 + $i), $this->branchA, $this->fifty);
            $this->pay($this->bill($service, sprintf('INV-202612-%05d', 100 + $i), 2026, 12, '200000', '2026-12-10'), '200000', '2026-12-06 10:00', paidInFull: true);
        }

        $this->assertSame($before, $count(), 'Agregat SQL: jumlah query tetap walau ada 40 invoice dan pembayaran baru.');
    }
}
