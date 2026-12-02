<?php

namespace Tests\Feature\Customer;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use Tests\Feature\Core\CoreScreenTestCase;

/**
 * A tenant with one branch, area, router, PPP profile, and package.
 */
abstract class CustomerScreenTestCase extends CoreScreenTestCase
{
    protected Branch $branchA;

    protected Area $areaA;

    protected Router $router;

    protected RouterProfile $profile;

    protected BillingPackage $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = $this->branch(['name' => 'Cabang Bandung']);
        $this->areaA = Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'name' => 'Coblong']);
        $this->router = Router::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id, 'name' => 'RTR-BDG']);
        $this->profile = RouterProfile::factory()->create(['tenant_id' => $this->tenant->id, 'router_id' => $this->router->id, 'name' => 'HF-20M', 'rate_limit' => '20M/20M']);
        $this->package = BillingPackage::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Home Fiber 20 Mbps', 'price' => '120000']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function customerForm(array $overrides = []): array
    {
        return [
            'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id, 'name' => 'Budi Santoso',
            'phone' => '0812-3456-7890', 'email' => 'budi@mail.test', 'address' => 'Jl. Dago No. 1',
            'identity_type' => 'KTP', 'identity_number' => 'SIMULASI-3273000000000001', ...$overrides,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function serviceForm(array $overrides = []): array
    {
        return [
            'router_id' => $this->router->id, 'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id,
            'username' => 'budi01', 'password' => 'rahasia123', 'static_ip' => null, ...$overrides,
        ];
    }
}
