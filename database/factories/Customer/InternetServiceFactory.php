<?php

namespace Database\Factories\Customer;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternetService>
 */
class InternetServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'code' => fake()->unique()->numerify('SV-#####'),
            'customer_id' => fn (array $attributes) => Customer::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'router_id' => fn (array $attributes) => Router::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'profile_id' => fn (array $attributes) => RouterProfile::factory()->state(['tenant_id' => $attributes['tenant_id'], 'router_id' => $attributes['router_id']]),
            'billing_package_id' => fn (array $attributes) => BillingPackage::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'service_type' => 'pppoe',
            'username' => fake()->unique()->userName().fake()->numerify('###'),
            'password' => fake()->password(8, 12),
            'mac_address' => fake()->macAddress(),
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'installed_at' => now(),
        ];
    }
}
