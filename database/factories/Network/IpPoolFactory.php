<?php

namespace Database\Factories\Network;

use App\Modules\Core\Models\Tenant;
use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\Router;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IpPool>
 */
class IpPoolFactory extends Factory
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
            'router_id' => fn (array $attributes) => Router::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'name' => 'pool-'.fake()->word(),
            'ranges' => '10.10.0.2-10.10.0.254',
        ];
    }
}
