<?php

namespace Tests\Feature\Demo;

use App\Modules\Core\Rbac\SystemRole;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

/**
 * DemoSeeder (S2.7): counts, roles, prices, safety guards, idempotency,
 * and docs/akun-demo.md matching what the seeder creates.
 */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'sandi-uji-demo';

    private const DOMAINS = ['demo-nusantara.test', 'demo-priangan.test'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['demo.password' => self::PASSWORD]);
    }

    private function seedDemo(): void
    {
        $this->seed(DemoSeeder::class);
    }

    private function tenantId(string $domain): int
    {
        return (int) DB::table('tenants')->where('domain', $domain)->value('id');
    }

    public function test_creates_two_tenants_three_branches_and_fifty_customers(): void
    {
        $this->seedDemo();

        $this->assertSame(self::DOMAINS, DB::table('tenants')->orderBy('domain')->pluck('domain')->all());
        $this->assertSame(3, DB::table('branches')->count());
        $this->assertSame(6, DB::table('areas')->count());
        $this->assertSame(50, DB::table('customers')->count());
        $this->assertSame(35, DB::table('customers')->where('tenant_id', $this->tenantId('demo-nusantara.test'))->count());
        $this->assertSame(15, DB::table('customers')->where('tenant_id', $this->tenantId('demo-priangan.test'))->count());

        $this->assertSame(
            // The status cycle gives 34/6/6/4; the portal demo isolates SV-00006 in each tenant.
            ['active' => 32, 'isolated' => 8, 'pending' => 6, 'terminated' => 4],
            DB::table('customers')->selectRaw('status, count(*) as total')->groupBy('status')->orderBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total)->all(),
        );
    }

    public function test_customer_data_is_indonesian_and_fictional(): void
    {
        $this->seedDemo();

        $customers = DB::table('customers')->get();

        foreach ($customers as $customer) {
            $this->assertMatchesRegularExpression('/^CUST-\d{5}$/', $customer->code);
            $this->assertMatchesRegularExpression('/^08\d{10}$/', $customer->phone);
            $this->assertStringStartsWith('SIMULASI-', $customer->identity_number);
            $this->assertSame('KTP', $customer->identity_type);
            $this->assertStringEndsWith('@mail.test', $customer->email);
        }

        $this->assertSame(50, $customers->pluck('email')->unique()->count());
    }

    public function test_packages_follow_lkp_prices_and_every_customer_has_a_service(): void
    {
        $this->seedDemo();

        foreach (self::DOMAINS as $domain) {
            $this->assertSame(
                ['Home Fiber 100 Mbps' => '150000.00', 'Home Fiber 20 Mbps' => '120000.00', 'Home Fiber 50 Mbps' => '142500.00'],
                DB::table('billing_packages')->where('tenant_id', $this->tenantId($domain))->orderBy('name')->pluck('price', 'name')->all(),
            );
        }
        $this->assertSame(0, DB::table('billing_packages')->where('tax_percentage', '!=', '11.00')->orWhere('category', '!=', 'ftth')->count());

        $this->assertSame(3, DB::table('routers')->count());
        $this->assertSame(9, DB::table('router_profiles')->count());
        $this->assertSame(50, DB::table('internet_services')->count());

        $mismatched = DB::table('internet_services as s')
            ->join('customers as c', 'c.id', '=', 's.customer_id')
            ->join('routers as r', 'r.id', '=', 's.router_id')
            ->join('billing_packages as p', 'p.id', '=', 's.billing_package_id')
            ->where(fn ($query) => $query->whereColumn('s.status', '!=', 'c.status')
                ->orWhereColumn('r.branch_id', '!=', 'c.branch_id')
                ->orWhereColumn('p.tenant_id', '!=', 'c.tenant_id'))
            ->count();
        $this->assertSame(0, $mismatched);
        $this->assertSame(6, DB::table('internet_services')->whereNull('installed_at')->count());
    }

    public function test_every_role_has_an_account_that_can_sign_in(): void
    {
        $this->seedDemo();

        $roles = DB::table('users')
            ->join('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->whereColumn('model_has_roles.tenant_id', 'users.tenant_id')
            ->pluck('roles.name', 'users.email');

        $this->assertCount(18, $roles);
        $this->assertEqualsCanonicalizing(
            array_map(fn (SystemRole $role) => $role->value, SystemRole::cases()),
            $roles->unique()->values()->all(),
        );
        $this->assertSame(
            DB::table('branches')->where('code', 'CMH-01')->value('id'),
            DB::table('users')->where('email', 'admin.cimahi@demo-nusantara.test')->value('branch_id'),
        );

        $this->assertTrue(Hash::check(self::PASSWORD, DB::table('users')->where('email', 'noc@demo-priangan.test')->value('password')));

        $this->post(route('login.store'), ['email' => 'keuangan@demo-nusantara.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('dashboard'));
    }

    public function test_reseller_wallets_and_vouchers_reconcile(): void
    {
        $this->seedDemo();

        $this->assertSame(
            ['RSL-001' => ['420000.00', '260000.00'], 'RSL-002' => ['60000.00'], 'RSL-003' => ['250000.00']],
            DB::table('reseller_wallets')->join('tenants', 'tenants.id', '=', 'reseller_wallets.tenant_id')
                ->orderBy('tenants.domain')->get(['code', 'balance'])->groupBy('code')->map(fn ($rows) => $rows->pluck('balance')->all())->sortKeys()->all(),
        );
        $this->assertSame(80, DB::table('vouchers')->count());
        $this->assertSame(4, DB::table('hotspot_profiles')->count());
        $this->assertSame(0, Artisan::call('wallet:reconcile'));
    }

    public function test_every_area_has_odc_odp_and_mapped_customers_within_capacity(): void
    {
        $this->seedDemo();

        $this->assertSame([6, 24, 50], [DB::table('odcs')->count(), DB::table('odps')->count(), DB::table('customer_maps')->count()]);
        $overfull = DB::selectOne(<<<'SQL'
            select count(*) as n from odps
            where total_ports < (
                select count(*) from customer_maps join customers on customers.id = customer_maps.customer_id
                where customer_maps.odp_id = odps.id and customers.status <> 'terminated'
            )
            SQL)->n;
        $this->assertSame(0, $overfull);
        $this->assertGreaterThan(0, DB::table('odps')->where('total_ports', 2)->count());
    }

    /**
     * Portal demo: accounts with DEMO_PASSWORD, this month's invoices, and
     * SV-00006 isolated for an overdue invoice that the portal can pay.
     */
    public function test_portal_accounts_invoices_and_one_isolation_for_an_overdue_invoice(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04 10:00', 'Asia/Jakarta'));
        $this->seedDemo();

        $this->assertSame(
            DB::table('customers')->where('status', '!=', 'terminated')->count(),
            DB::table('customer_accounts')->count(),
        );
        $account = DB::table('customer_accounts')->join('customers', 'customers.id', '=', 'customer_accounts.customer_id')->where('customers.code', 'CUST-00001')->first();
        $this->assertTrue(Hash::check(self::PASSWORD, $account->password));

        foreach (self::DOMAINS as $domain) {
            $tenantId = $this->tenantId($domain);
            $service = DB::table('internet_services')->where('tenant_id', $tenantId)->where('code', 'SV-00006')->first();
            $this->assertSame('isolated', $service->status, $domain);

            $isolation = DB::table('service_isolations')->where('internet_service_id', $service->id)->whereNull('restored_at')->sole();
            $overdue = DB::table('invoices')->whereIn('id', json_decode($isolation->invoice_ids))->sole();
            $this->assertSame(['unpaid', '2026-11-10'], [$overdue->status, $overdue->due_date]);

            $this->assertGreaterThan(0, DB::table('invoices')->where('tenant_id', $tenantId)->where('period_month', 12)->where('status', 'unpaid')->count());
        }
    }

    public function test_running_again_changes_nothing(): void
    {
        $this->seedDemo();
        $before = $this->tableCounts();

        $this->seedDemo();

        $this->assertSame($before, $this->tableCounts());
    }

    /**
     * Calls the seeder directly: `db:seed` in production already stops at
     * its own confirmation, which would hide whether the seeder's guard works.
     */
    public function test_refuses_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DemoSeeder tidak boleh dijalankan di lingkungan production.');

        try {
            $this->app->call([new DemoSeeder, 'run']);
        } finally {
            $this->assertSame(0, DB::table('tenants')->count());
        }
    }

    public function test_refuses_without_demo_password(): void
    {
        config(['demo.password' => '']);

        $this->expectExceptionMessage('DEMO_PASSWORD kosong.');

        $this->seedDemo();
    }

    /**
     * docs/akun-demo.md is the list testers read; it must match the seeder.
     */
    public function test_akun_demo_document_matches_the_seeded_accounts(): void
    {
        $this->seedDemo();

        preg_match_all('/^\| (\S+@\S+\.test) \| ([^|]+) \| ([^|]+) \| ([^|]+) \|$/m', file_get_contents(base_path('docs/akun-demo.md')), $matches, PREG_SET_ORDER);
        $documented = collect($matches)->map(fn (array $row) => implode(' | ', array_map('trim', array_slice($row, 1))))->sort()->values()->all();

        $seeded = DB::table('users')
            ->join('tenants', 'tenants.id', '=', 'users.tenant_id')
            ->leftJoin('branches', 'branches.id', '=', 'users.branch_id')
            ->join('model_has_roles', fn ($join) => $join->on('model_has_roles.model_id', '=', 'users.id')->whereColumn('model_has_roles.tenant_id', 'users.tenant_id'))
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->get(['users.email', 'roles.name as role', 'tenants.name as tenant', 'branches.name as branch'])
            ->map(fn ($user) => implode(' | ', [$user->email, SystemRole::from($user->role)->label(), $user->tenant, $user->branch ?? 'Semua cabang']))
            ->sort()->values()->all();

        $this->assertCount(18, $documented);
        $this->assertSame($seeded, $documented);
        $this->assertStringNotContainsString(self::PASSWORD, file_get_contents(base_path('docs/akun-demo.md')));
    }

    /**
     * @return array<string, int>
     */
    private function tableCounts(): array
    {
        return collect(['tenants', 'branches', 'areas', 'users', 'roles', 'model_has_roles', 'billing_packages', 'routers', 'router_profiles', 'customers', 'internet_services', 'hotspot_profiles', 'reseller_wallets', 'wallet_transactions', 'vouchers'])
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }
}
