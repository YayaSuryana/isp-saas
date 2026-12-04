<?php

namespace Database\Seeders;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Billing\Models\CashAccount;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Billing\Services\InvoiceStatus;
use App\Modules\Billing\Services\IsolirService;
use App\Modules\Billing\Support\Rupiah;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\RbacProvisioner;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerAccount;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Gis\Models\CustomerMap;
use App\Modules\Gis\Models\Odc;
use App\Modules\Gis\Models\Odp;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Services\VoucherBatchService;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Demo data for UAT (session S2.7, decisions DEMO-A to DEMO-G).
 *
 * Run by hand: php artisan db:seed --class=DemoSeeder. Refuses production
 * and an empty DEMO_PASSWORD. A demo tenant that already exists (matched
 * on its .test domain) is skipped, so running it again changes nothing.
 * Customer data comes from Faker id_ID with a fixed seed, so every run
 * produces the same people.
 */
class DemoSeeder extends Seeder
{
    public const FAKER_SEED = 20261202;

    /**
     * Middle of each demo area (approximate, for the GIS map). One ODC sits
     * there with four ODP around it; customers of the area are placed near
     * an ODP and connected to it while it has a free port.
     *
     * @var array<string, array{float, float}>
     */
    private const AREA_CENTERS = [
        'BDG-CBL' => [-6.8875, 107.6135],
        'BDG-ANT' => [-6.9160, 107.6610],
        'CMH-TGH' => [-6.8722, 107.5420],
        'CMH-UTR' => [-6.8530, 107.5440],
        'GRT-TRK' => [-7.2170, 107.8930],
        'GRT-KOT' => [-7.2200, 107.9080],
    ];

    /**
     * ODP offsets from the area centre in metres (north, east) and their
     * ports; the first one is small so the demo shows a full ODP.
     *
     * @var list<array{int, int, int}>
     */
    private const ODP_LAYOUT = [[180, 120, 2], [-150, 220, 8], [-220, -160, 8], [140, -260, 8]];

    /**
     * Prices from the LKP sample (decision DEMO-C).
     *
     * @var list<array{name: string, price: string, rate_limit: string, profile: string, share: int}>
     */
    public const PACKAGES = [
        ['name' => 'Home Fiber 20 Mbps', 'price' => '120000.00', 'rate_limit' => '20M/20M', 'profile' => 'HF-20M', 'share' => 5],
        ['name' => 'Home Fiber 50 Mbps', 'price' => '142500.00', 'rate_limit' => '50M/50M', 'profile' => 'HF-50M', 'share' => 3],
        ['name' => 'Home Fiber 100 Mbps', 'price' => '150000.00', 'rate_limit' => '100M/100M', 'profile' => 'HF-100M', 'share' => 2],
    ];

    public const TAX_PERCENTAGE = '11.00';

    /**
     * Hotspot voucher profiles per tenant, on the router of the main branch (S3.7).
     *
     * @var list<array{name: string, price: string, reseller_price: string, validity_minutes: int, rate_limit: string}>
     */
    public const HOTSPOT_PROFILES = [
        ['name' => 'Voucher 1 Hari', 'price' => '5000.00', 'reseller_price' => '4000.00', 'validity_minutes' => 1440, 'rate_limit' => '5M/5M'],
        ['name' => 'Voucher 7 Hari', 'price' => '25000.00', 'reseller_price' => '20000.00', 'validity_minutes' => 10080, 'rate_limit' => '10M/10M'],
    ];

    /**
     * Customer status per position in a branch, repeated (decision DEMO-A).
     * Out of every 10 customers: 7 active, 1 pending, 1 isolated, 1 terminated.
     */
    /**
     * Active service that the portal demo isolates for an overdue invoice
     * (the 6th customer of each tenant).
     */
    private const PORTAL_ISOLATED_SERVICE = 'SV-00006';

    private const STATUS_CYCLE = ['active', 'active', 'pending', 'active', 'isolated', 'active', 'active', 'terminated', 'active', 'active'];

    /**
     * The two fictional ISPs. Users: email local part => [name, role, branch code or null].
     *
     * @var list<array{name: string, domain: string, prefix: string, city: string, province: string, wallets: array<string, array{code: string, topup: string, batch: ?array{int, int}}>, branches: list<array{code: string, name: string, city: string, main: bool, router_ip: string, customers: int, areas: list<array{code: string, name: string}>}>, users: array<string, array{string, SystemRole, ?string}>}>
     */
    public const TENANTS = [
        [
            'name' => 'ISP Demo Nusantara',
            'domain' => 'demo-nusantara.test',
            'prefix' => 'nus',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'branches' => [
                ['code' => 'BDG-01', 'name' => 'Cabang Bandung', 'city' => 'Bandung', 'main' => true, 'router_ip' => '10.20.1.1', 'customers' => 20, 'areas' => [
                    ['code' => 'BDG-CBL', 'name' => 'Coblong'],
                    ['code' => 'BDG-ANT', 'name' => 'Antapani'],
                ]],
                ['code' => 'CMH-01', 'name' => 'Cabang Cimahi', 'city' => 'Cimahi', 'main' => false, 'router_ip' => '10.20.2.1', 'customers' => 15, 'areas' => [
                    ['code' => 'CMH-TGH', 'name' => 'Cimahi Tengah'],
                    ['code' => 'CMH-UTR', 'name' => 'Cimahi Utara'],
                ]],
            ],
            'users' => [
                'superadmin' => ['Sari Wulandari', SystemRole::Superadmin, null],
                'admin' => ['Agus Pratama', SystemRole::AdminCabang, null],
                'admin.cimahi' => ['Dedi Kurniawan', SystemRole::AdminCabang, 'CMH-01'],
                'noc' => ['Rudi Hartono', SystemRole::Noc, null],
                'keuangan' => ['Maya Lestari', SystemRole::Keuangan, null],
                'teknisi' => ['Yusuf Maulana', SystemRole::Teknisi, null],
                'helpdesk' => ['Fitri Handayani', SystemRole::Helpdesk, null],
                'reseller' => ['Bayu Saputra', SystemRole::Reseller, null],
                'reseller2' => ['Siti Aminah', SystemRole::Reseller, null],
                'reseller3' => ['Joko Susilo', SystemRole::Reseller, null],
                'eksekutif' => ['Hendra Wijaya', SystemRole::Eksekutif, null],
            ],
            // Reseller wallets (S3.7): code, top-up, optional batch [profile index, qty].
            'wallets' => [
                'reseller' => ['code' => 'RSL-001', 'topup' => '500000.00', 'batch' => [0, 20]],
                'reseller2' => ['code' => 'RSL-002', 'topup' => '60000.00', 'batch' => null],
                'reseller3' => ['code' => 'RSL-003', 'topup' => '1250000.00', 'batch' => [1, 50]],
            ],
        ],
        [
            'name' => 'ISP Demo Priangan',
            'domain' => 'demo-priangan.test',
            'prefix' => 'pri',
            'city' => 'Garut',
            'province' => 'Jawa Barat',
            'branches' => [
                ['code' => 'GRT-01', 'name' => 'Cabang Garut', 'city' => 'Garut', 'main' => true, 'router_ip' => '10.30.1.1', 'customers' => 15, 'areas' => [
                    ['code' => 'GRT-TRK', 'name' => 'Tarogong Kidul'],
                    ['code' => 'GRT-KOT', 'name' => 'Garut Kota'],
                ]],
            ],
            'users' => [
                'admin' => ['Rina Marlina', SystemRole::AdminCabang, null],
                'noc' => ['Iwan Setiawan', SystemRole::Noc, null],
                'keuangan' => ['Dewi Anggraini', SystemRole::Keuangan, null],
                'teknisi' => ['Asep Sunandar', SystemRole::Teknisi, null],
                'helpdesk' => ['Lina Kartika', SystemRole::Helpdesk, null],
                'reseller' => ['Ujang Rahmat', SystemRole::Reseller, null],
                'eksekutif' => ['Tono Firmansyah', SystemRole::Eksekutif, null],
            ],
            'wallets' => [
                'reseller' => ['code' => 'RSL-001', 'topup' => '300000.00', 'batch' => [0, 10]],
            ],
        ],
    ];

    public function run(RbacProvisioner $provisioner, TenantContext $tenantContext): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di lingkungan production.');
        }

        $password = (string) config('demo.password');

        if ($password === '') {
            throw new RuntimeException('DEMO_PASSWORD kosong. Isi di .env (lihat .env.example) sebelum menjalankan DemoSeeder.');
        }

        $provisioner->provisionPlatform();

        $faker = FakerFactory::create('id_ID');
        $faker->seed(self::FAKER_SEED);

        foreach (self::TENANTS as $definition) {
            $existing = Tenant::withTrashed()->where('domain', $definition['domain'])->first();

            if ($existing !== null) {
                $this->completeExistingTenant($existing, $definition, $tenantContext);

                continue;
            }

            DB::transaction(function () use ($definition, $password, $faker, $provisioner, $tenantContext): void {
                $tenant = Tenant::query()->create([
                    'name' => $definition['name'],
                    'domain' => $definition['domain'],
                    'owner_name' => $definition['users']['admin'][0],
                    'owner_email' => 'admin@'.$definition['domain'],
                    'city' => $definition['city'],
                    'province' => $definition['province'],
                    'plan' => 'Demo',
                    'max_customers' => 500,
                    'max_routers' => 10,
                    'is_active' => true,
                    'expired_at' => now()->addYear()->startOfDay(),
                ]);

                $provisioner->provisionTenant($tenant->id);

                $tenantContext->run($tenant->id, function () use ($tenant, $definition, $password, $faker): void {
                    $this->seedTenant($tenant, $definition, $password, $faker);
                });

                $this->command?->info("Tenant {$definition['name']} dibuat.");
            });
        }
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedTenant(Tenant $tenant, array $definition, string $password, Generator $faker): void
    {
        $packages = $this->seedPackages($tenant);
        $branches = [];
        $mainRouter = null;
        $customerNumber = 0;

        foreach ($definition['branches'] as $branchDefinition) {
            $branch = Branch::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $branchDefinition['name'],
                'code' => $branchDefinition['code'],
                'city' => $branchDefinition['city'],
                'is_active' => true,
                'is_main' => $branchDefinition['main'],
            ]);
            $branches[$branchDefinition['code']] = $branch;

            $areas = collect($branchDefinition['areas'])->map(fn (array $area): Area => Area::query()->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'name' => $area['name'],
                'code' => $area['code'],
                'is_active' => true,
            ]))->values();

            [$router, $profiles] = $this->seedRouter($tenant, $branch, $areas->first(), $branchDefinition['router_ip'], $faker);
            $mainRouter ??= $router;

            for ($position = 0; $position < $branchDefinition['customers']; $position++) {
                $customerNumber++;
                $this->seedCustomer(
                    $tenant, $branch, $areas[$position % $areas->count()], $router, $profiles, $packages,
                    $definition['prefix'], $customerNumber, self::STATUS_CYCLE[$position % count(self::STATUS_CYCLE)],
                    $branchDefinition['city'], $faker,
                );
            }
        }

        $this->seedCashAccounts($tenant, array_values($branches));
        $this->seedNetworkMap($tenant);

        $users = [];

        foreach ($definition['users'] as $localPart => [$name, $role, $branchCode]) {
            $users[$localPart] = $user = User::query()->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branchCode === null ? null : $branches[$branchCode]->id,
                'area_id' => null,
                'name' => $name,
                'email' => $localPart.'@'.$definition['domain'],
                'password' => $password,
                'status' => 'active',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $user->assignRole($role->value);
        }

        $this->seedWallets($tenant, $definition, $users, $mainRouter);
        $this->seedPortal($tenant, $password);
    }

    /**
     * A demo tenant seeded before S3.7 lacks hotspot profiles and wallets;
     * add them from the existing users and router. Anything else is left as
     * it is, so data entered during UAT survives.
     *
     * @param  array<string, mixed>  $definition
     */
    private function completeExistingTenant(Tenant $tenant, array $definition, TenantContext $tenantContext): void
    {
        $tenantContext->run($tenant->id, function () use ($tenant, $definition): void {
            if (! CashAccount::query()->exists()) {
                $this->seedCashAccounts($tenant, Branch::query()->orderByDesc('is_main')->orderBy('id')->get()->all());
                $this->command?->info("Tenant {$definition['name']} dilengkapi: akun kas loket.");
            }

            if (! Odc::query()->exists()) {
                $this->seedNetworkMap($tenant);
                $this->command?->info("Tenant {$definition['name']} dilengkapi: ODC, ODP, dan lokasi pelanggan.");
            }

            if (! CustomerAccount::query()->exists()) {
                $this->seedPortal($tenant, (string) config('demo.password'));
                $this->command?->info("Tenant {$definition['name']} dilengkapi: akun portal pelanggan dan tagihan demo.");
            }

            if (HotspotProfile::query()->exists()) {
                $this->command?->info("Tenant {$definition['name']} sudah lengkap, dilewati.");

                return;
            }

            $users = User::query()
                ->whereIn('email', array_map(fn (string $localPart) => $localPart.'@'.$definition['domain'], array_keys($definition['users'])))
                ->get()
                ->keyBy(fn (User $user) => strstr($user->email, '@', true))
                ->all();
            $missing = array_diff(array_keys($definition['users']), array_keys($users));

            foreach ($missing as $localPart) {
                [$name, $role] = $definition['users'][$localPart];
                $users[$localPart] = User::query()->create([
                    'tenant_id' => $tenant->id, 'branch_id' => null, 'area_id' => null, 'name' => $name,
                    'email' => $localPart.'@'.$definition['domain'], 'password' => (string) config('demo.password'),
                    'status' => 'active', 'is_active' => true, 'email_verified_at' => now(),
                ]);
                $users[$localPart]->assignRole($role->value);
            }

            DB::transaction(fn () => $this->seedWallets($tenant, $definition, $users, Router::query()->orderBy('id')->firstOrFail()));
            $this->command?->info("Tenant {$definition['name']} dilengkapi: profil hotspot, wallet reseller, voucher.");
        });
    }

    /**
     * Customer portal demo (session Portal Pelanggan): a portal account with
     * DEMO_PASSWORD for every customer that is not terminated, this month's
     * invoices through BillingService, and one customer isolated by
     * IsolirService for an overdue invoice of last month, so paying it in the
     * portal opens the service again. ONTs come from acs:sync, ticket
     * categories are created on first use.
     */
    private function seedPortal(Tenant $tenant, string $password): void
    {
        $now = CarbonImmutable::now();

        Customer::query()->where('status', '!=', 'terminated')->orderBy('id')->each(
            fn (Customer $customer) => CustomerAccount::query()->firstOrCreate(
                ['customer_id' => $customer->id],
                ['tenant_id' => $tenant->id, 'password' => $password],
            ),
        );

        app(BillingService::class)->generateInvoices($tenant->id, $now);

        $service = InternetService::query()->where('code', self::PORTAL_ISOLATED_SERVICE)->where('status', 'active')->first();

        if ($service === null) {
            return;
        }

        $settings = BillingSettings::forTenant($tenant->id);
        $periodStart = $now->setTimezone($settings->timezone)->startOfMonth()->subMonthNoOverflow();

        if (! Invoice::query()->where('internet_service_id', $service->id)->where('period_year', $periodStart->year)->where('period_month', $periodStart->month)->exists()) {
            $package = BillingPackage::query()->findOrFail($service->billing_package_id);
            $subtotal = Rupiah::of((string) $package->getRawOriginal('price'));
            $tax = Rupiah::percentRoundedDown($subtotal, Rupiah::of((string) ($package->getRawOriginal('tax_percentage') ?? '0')));
            $prefix = 'INV-'.$periodStart->format('Ym').'-';
            $last = Invoice::withTrashed()->where('invoice_number', 'like', $prefix.'%')->max('invoice_number');

            Invoice::query()->create([
                'tenant_id' => $tenant->id,
                'customer_id' => $service->customer_id,
                'internet_service_id' => $service->id,
                'invoice_number' => $prefix.sprintf('%05d', $last === null ? 1 : (int) substr($last, -5) + 1),
                'period_month' => $periodStart->month,
                'period_year' => $periodStart->year,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodStart->endOfMonth()->toDateString(),
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => '0.00',
                'penalty' => '0.00',
                'total' => BillingService::total($subtotal, $tax, '0.00', '0.00'),
                'status' => InvoiceStatus::Unpaid->value,
                'due_date' => $periodStart->setDay(min($settings->dueDay, $periodStart->daysInMonth))->toDateString(),
            ]);
        }

        app(IsolirService::class)->isolate($tenant->id, $service->id, $now);
    }

    /**
     * Hotspot profiles, reseller wallets with a top-up, and voucher batches,
     * all through WalletService and VoucherBatchService so the ledger
     * reconciles (S3.7).
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, User>  $users
     */
    private function seedWallets(Tenant $tenant, array $definition, array $users, Router $router): void
    {
        $profiles = array_map(fn (array $profile): HotspotProfile => HotspotProfile::query()->create([
            'tenant_id' => $tenant->id,
            'router_id' => $router->id,
            'shared_users' => 1,
            ...$profile,
        ]), self::HOTSPOT_PROFILES);

        foreach ($definition['wallets'] as $localPart => $walletDefinition) {
            $owner = $users[$localPart];
            $wallet = ResellerWallet::query()->create([
                'tenant_id' => $tenant->id,
                'code' => $walletDefinition['code'],
                'user_id' => $owner->id,
                'balance' => 0,
            ]);

            app(WalletService::class)->credit(
                $wallet->id, $walletDefinition['topup'], "demo-topup:{$definition['domain']}:{$wallet->code}",
                'Setoran tunai · data demo', createdBy: $users['keuangan']->id,
            );

            if ($walletDefinition['batch'] !== null) {
                [$profileIndex, $qty] = $walletDefinition['batch'];
                app(VoucherBatchService::class)->generate($owner->id, $profiles[$profileIndex]->id, $qty, "demo-batch:{$definition['domain']}:{$wallet->code}");
            }
        }
    }

    /**
     * A cash drawer per branch (default for the cashier) and a bank account
     * at the main branch, so the Kasir modal has payment methods.
     *
     * @param  list<Branch>  $branches
     */
    private function seedCashAccounts(Tenant $tenant, array $branches): void
    {
        foreach ($branches as $branch) {
            CashAccount::query()->create([
                'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Kas Tunai Loket '.$branch->name,
                'balance' => 0, 'is_default' => true, 'is_active' => true,
            ]);

            if ($branch->is_main) {
                CashAccount::query()->create([
                    'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Rekening Operasional', 'bank_name' => 'BCA',
                    'account_number' => '1234567890', 'balance' => 0, 'is_default' => false, 'is_active' => true,
                ]);
            }
        }
    }

    /**
     * @return list<BillingPackage>
     */
    private function seedPackages(Tenant $tenant): array
    {
        return array_map(fn (array $package): BillingPackage => BillingPackage::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $package['name'],
            'category' => 'ftth',
            'price' => $package['price'],
            'tax_percentage' => self::TAX_PERCENTAGE,
        ]), self::PACKAGES);
    }

    /**
     * One demo router per branch with a PPPoE profile per package
     * (decision DEMO-B). Nothing connects to a real MikroTik.
     *
     * @return array{Router, list<RouterProfile>}
     */
    private function seedRouter(Tenant $tenant, Branch $branch, Area $area, string $ip, Generator $faker): array
    {
        $router = Router::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'area_id' => $area->id,
            'name' => 'RTR-'.$branch->code,
            'ip_address' => $ip,
            'api_port' => 8728,
            'api_user' => 'demo',
            'api_password' => $faker->regexify('[A-Za-z0-9]{16}'),
            'status' => 'offline',
        ]);

        $profiles = array_map(fn (array $package): RouterProfile => RouterProfile::query()->create([
            'tenant_id' => $tenant->id,
            'router_id' => $router->id,
            'name' => $package['profile'],
            'type' => 'pppoe',
            'rate_limit' => $package['rate_limit'],
            'is_active' => true,
        ]), self::PACKAGES);

        return [$router, $profiles];
    }

    /**
     * @param  list<RouterProfile>  $profiles
     * @param  list<BillingPackage>  $packages
     */
    private function seedCustomer(
        Tenant $tenant,
        Branch $branch,
        Area $area,
        Router $router,
        array $profiles,
        array $packages,
        string $prefix,
        int $number,
        string $status,
        string $city,
        Generator $faker,
    ): void {
        $gender = $number % 2 === 0 ? 'female' : 'male';
        $name = $faker->firstName($gender).' '.$faker->lastName($gender);
        $code = sprintf('%05d', $number);
        $packageIndex = $this->packageIndexFor($number);
        $installedAt = $status === 'pending' ? null : now()->subDays(30 + $number * 3)->setTime(10, 0);

        $customer = Customer::query()->create([
            'tenant_id' => $tenant->id,
            'code' => 'CUST-'.$code,
            'branch_id' => $branch->id,
            'area_id' => $area->id,
            'name' => $name,
            'email' => Str::slug($name, '.').$number.'@mail.test',
            'phone' => '08'.$faker->randomElement(['12', '13', '21', '52', '57', '77', '78', '95']).$faker->numerify('########'),
            'address' => $faker->streetAddress().', '.$area->name.', '.$city,
            'identity_type' => 'KTP',
            'identity_number' => 'SIMULASI-'.$faker->numerify('################'),
            'status' => $status,
        ]);

        InternetService::query()->create([
            'tenant_id' => $tenant->id,
            'code' => 'SV-'.$code,
            'customer_id' => $customer->id,
            'router_id' => $router->id,
            'profile_id' => $profiles[$packageIndex]->id,
            'billing_package_id' => $packages[$packageIndex]->id,
            'service_type' => 'pppoe',
            'username' => $prefix.$code,
            'password' => $faker->regexify('[a-z0-9]{10}'),
            'mac_address' => $faker->macAddress(),
            'billing_cycle' => 'monthly',
            'status' => $status,
            'installed_at' => $installedAt,
        ]);
    }

    /**
     * ODC, ODP, and customer locations per demo area (GIS session). Uses its
     * own Faker seed so the other demo data stays the same.
     */
    private function seedNetworkMap(Tenant $tenant): void
    {
        $faker = FakerFactory::create('id_ID');
        $faker->seed(self::FAKER_SEED + 8);
        $point = fn (float $lat, float $lng): string => sprintf('SRID=4326;POINT(%.7F %.7F)', $lng, $lat);
        $offset = fn (array $from, float $north, float $east): array => [
            $from[0] + $north / 111320,
            $from[1] + $east / (111320 * cos(deg2rad($from[0]))),
        ];

        foreach (Area::query()->whereIn('code', array_keys(self::AREA_CENTERS))->orderBy('id')->get() as $area) {
            $center = self::AREA_CENTERS[$area->code];
            $odc = Odc::query()->create([
                'tenant_id' => $tenant->id, 'code' => 'ODC-'.$area->code, 'name' => 'ODC '.$area->name,
                'total_ports' => 48, 'location' => $point(...$center),
            ]);
            $odps = [];

            foreach (self::ODP_LAYOUT as $index => [$north, $east, $ports]) {
                $odps[] = ['model' => Odp::query()->create([
                    'tenant_id' => $tenant->id, 'odc_id' => $odc->id, 'code' => sprintf('ODP-%s-%02d', $area->code, $index + 1),
                    'name' => sprintf('ODP %s %d', $area->name, $index + 1), 'total_ports' => $ports,
                    'location' => $point(...$offset($center, $north, $east)),
                ]), 'at' => $offset($center, $north, $east), 'free' => $ports];
            }

            $customers = Customer::query()->where('area_id', $area->id)->orderBy('id')->get(['id', 'status']);

            foreach ($customers as $position => $customer) {
                $slot = $position % count($odps);
                $holdsPort = $customer->status !== 'terminated';
                $target = null;

                for ($step = 0; $step < count($odps); $step++) {
                    $candidate = ($slot + $step) % count($odps);

                    if (! $holdsPort || $odps[$candidate]['free'] > 0) {
                        $target = $candidate;
                        break;
                    }
                }

                $near = $odps[$target ?? $slot]['at'];
                $angle = deg2rad($faker->numberBetween(0, 359));
                $distance = $faker->numberBetween(25, 140);

                CustomerMap::query()->create([
                    'tenant_id' => $tenant->id,
                    'customer_id' => $customer->id,
                    'odp_id' => $target === null ? null : $odps[$target]['model']->id,
                    'location' => $point(...$offset($near, $distance * cos($angle), $distance * sin($angle))),
                ]);

                if ($target !== null && $holdsPort) {
                    $odps[$target]['free']--;
                }
            }
        }
    }

    /**
     * Spreads customers over the packages by their share (5:3:2).
     */
    private function packageIndexFor(int $number): int
    {
        $slot = ($number - 1) % array_sum(array_column(self::PACKAGES, 'share'));

        foreach (self::PACKAGES as $index => $package) {
            if ($slot < $package['share']) {
                return $index;
            }

            $slot -= $package['share'];
        }

        return 0;
    }
}
