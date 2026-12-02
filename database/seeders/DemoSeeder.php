<?php

namespace Database\Seeders;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\RbacProvisioner;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use App\Shared\Tenancy\TenantContext;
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
     * Customer status per position in a branch, repeated (decision DEMO-A).
     * Out of every 10 customers: 7 active, 1 pending, 1 isolated, 1 terminated.
     */
    private const STATUS_CYCLE = ['active', 'active', 'pending', 'active', 'isolated', 'active', 'active', 'terminated', 'active', 'active'];

    /**
     * The two fictional ISPs. Users: email local part => [name, role, branch code or null].
     *
     * @var list<array{name: string, domain: string, prefix: string, city: string, province: string, branches: list<array{code: string, name: string, city: string, main: bool, router_ip: string, customers: int, areas: list<array{code: string, name: string}>}>, users: array<string, array{string, SystemRole, ?string}>}>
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
                'eksekutif' => ['Hendra Wijaya', SystemRole::Eksekutif, null],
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
            if (Tenant::withTrashed()->where('domain', $definition['domain'])->exists()) {
                $this->command?->info("Tenant {$definition['name']} sudah ada, dilewati.");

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

            for ($position = 0; $position < $branchDefinition['customers']; $position++) {
                $customerNumber++;
                $this->seedCustomer(
                    $tenant, $branch, $areas[$position % $areas->count()], $router, $profiles, $packages,
                    $definition['prefix'], $customerNumber, self::STATUS_CYCLE[$position % count(self::STATUS_CYCLE)],
                    $branchDefinition['city'], $faker,
                );
            }
        }

        foreach ($definition['users'] as $localPart => [$name, $role, $branchCode]) {
            $user = User::query()->create([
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
