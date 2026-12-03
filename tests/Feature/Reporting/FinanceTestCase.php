<?php

namespace Tests\Feature\Reporting;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\ServiceIsolation;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\VoucherBatch;
use Carbon\CarbonImmutable;
use Tests\Feature\Billing\BillingTestCase;

/**
 * One month of finance data, today 14 December 2026 10:00 WIB
 * (billing.isolation_grace_days 3):
 *
 * | invoice | customer | branch | package | period | total | paid | due | today |
 * |---|---|---|---|---|---|---|---|---|
 * | A1 | Ani | A | 20 Mbps | Dec | 100 000 | 100 000 on 5 Dec | 10 Dec | paid |
 * | A2 | Bayu | A | 50 Mbps | Dec | 200 000 | 50 000 on 8 Dec | 10 Dec | overdue, 4 days; isolated |
 * | B1 | Citra | B | 20 Mbps | Dec | 300 000 | – | 12 Dec | grace, 2 days |
 * | A3 | Bayu | A | 50 Mbps | Jan 2027 | 200 000 | – | 10 Jan | current |
 * | A0 | Ani | A | 20 Mbps | Nov | 100 000 | 100 000 on 20 Nov | 10 Nov | paid |
 * | B0 | Citra | B | 20 Mbps | Nov | 999 | – | – | cancelled |
 *
 * Vouchers: Rp40 000 sold to a branch A reseller on 3 Dec. Wallets: branch A
 * reseller Rp75 000, reseller without branch Rp25 000.
 */
abstract class FinanceTestCase extends BillingTestCase
{
    protected Branch $branchB;

    protected BillingPackage $fifty;

    /** @var array<string, Invoice> */
    protected array $invoices = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->at('2026-12-14 10:00');
        $this->branchB = $this->branch(['name' => 'Cabang Cimahi']);
        $this->fifty = BillingPackage::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Home Fiber 50 Mbps', 'price' => '200000']);
    }

    protected function seedFinance(): void
    {
        $ani = $this->subscriber('Ani Lestari', 'CUST-00001', $this->branchA, $this->package);
        $bayu = $this->subscriber('Bayu Pratama', 'CUST-00002', $this->branchA, $this->fifty);
        $citra = $this->subscriber('Citra Dewi', 'CUST-00003', $this->branchB, $this->package);

        $this->invoices['A0'] = $this->bill($ani, 'INV-202611-00001', 2026, 11, '100000', '2026-11-10');
        $this->invoices['A1'] = $this->bill($ani, 'INV-202612-00001', 2026, 12, '100000', '2026-12-10');
        $this->invoices['A2'] = $this->bill($bayu, 'INV-202612-00002', 2026, 12, '200000', '2026-12-10');
        $this->invoices['B1'] = $this->bill($citra, 'INV-202612-00003', 2026, 12, '300000', '2026-12-12');
        $this->invoices['A3'] = $this->bill($bayu, 'INV-202701-00001', 2027, 1, '200000', '2027-01-10');
        $this->invoices['B0'] = $this->bill($citra, 'INV-202611-00002', 2026, 11, '999', '2026-11-10', 'cancelled');

        $this->pay($this->invoices['A0'], '100000', '2026-11-20 09:00', paidInFull: true);
        $this->pay($this->invoices['A1'], '100000', '2026-12-05 08:00', paidInFull: true);
        $this->pay($this->invoices['A2'], '50000', '2026-12-08 13:30');

        ServiceIsolation::factory()->create([
            'tenant_id' => $this->tenant->id, 'internet_service_id' => $bayu->id, 'customer_id' => $bayu->customer_id,
            'invoice_ids' => [$this->invoices['A2']->id], 'isolated_at' => now(), 'restored_at' => null,
        ]);

        $reseller = $this->userWithRole(SystemRole::Reseller, branch: $this->branchA);
        $independent = $this->userWithRole(SystemRole::Reseller);
        ResellerWallet::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $reseller->id, 'code' => 'RSL-001', 'balance' => '75000']);
        ResellerWallet::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $independent->id, 'code' => 'RSL-002', 'balance' => '25000']);
        $profile = HotspotProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        VoucherBatch::factory()->create([
            'tenant_id' => $this->tenant->id, 'user_id' => $reseller->id, 'hotspot_profile_id' => $profile->id, 'qty' => 10, 'total_price' => '40000',
            'created_at' => CarbonImmutable::parse('2026-12-03 15:00', 'Asia/Jakarta')->utc(),
        ]);
    }

    protected function subscriber(string $name, string $code, Branch $branch, BillingPackage $package): InternetService
    {
        $area = $branch->is($this->branchA) ? $this->areaA : Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $branch->id]);
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $branch->id, 'area_id' => $area->id, 'name' => $name, 'code' => $code]);

        return InternetService::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'router_id' => $this->router->id,
            'profile_id' => $this->profile->id, 'billing_package_id' => $package->id, 'status' => 'active',
        ]);
    }

    protected function bill(InternetService $service, string $number, int $year, int $month, string $total, string $due, string $status = 'unpaid'): Invoice
    {
        $start = CarbonImmutable::create($year, $month, 1);

        return Invoice::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $service->customer_id, 'internet_service_id' => $service->id,
            'invoice_number' => $number, 'period_year' => $year, 'period_month' => $month,
            'period_start' => $start->toDateString(), 'period_end' => $start->endOfMonth()->toDateString(),
            'subtotal' => $total, 'tax' => '0', 'discount' => '0', 'penalty' => '0', 'total' => $total,
            'status' => $status, 'due_date' => $due, 'paid_at' => null,
            'created_at' => $start->setTimezone('Asia/Jakarta')->setTime(1, 0)->utc(),
        ]);
    }

    protected function pay(Invoice $invoice, string $amount, string $wib, bool $paidInFull = false): Payment
    {
        $at = CarbonImmutable::parse($wib, 'Asia/Jakarta')->utc();

        if ($paidInFull) {
            $invoice->forceFill(['status' => 'paid', 'paid_at' => $at])->save();
        }

        return Payment::factory()->create([
            'tenant_id' => $this->tenant->id, 'invoice_id' => $invoice->id, 'cash_account_id' => null, 'amount' => $amount,
            'payment_method' => 'cash', 'gateway' => 'manual', 'status' => 'success', 'paid_at' => $at,
        ]);
    }

    protected function adminOf(?Branch $branch = null): User
    {
        return $this->userWithRole(SystemRole::AdminCabang, branch: $branch);
    }
}
