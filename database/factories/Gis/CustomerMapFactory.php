<?php

namespace Database\Factories\Gis;

use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\Customer;
use App\Modules\Gis\Models\CustomerMap;
use App\Modules\Gis\Models\Odp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerMap>
 */
class CustomerMapFactory extends Factory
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
            'customer_id' => fn (array $attributes) => Customer::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'odp_id' => fn (array $attributes) => Odp::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'location' => sprintf('SRID=4326;POINT(%F %F)', fake()->longitude(106.7, 106.9), fake()->latitude(-6.3, -6.1)),
        ];
    }
}
