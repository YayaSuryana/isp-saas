<?php

namespace Database\Factories\Network;

use App\Modules\Core\Models\Tenant;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RouterProfile>
 */
class RouterProfileFactory extends Factory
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
            'name' => fake()->numberBetween(10, 100).'Mbps',
            'type' => 'pppoe',
            'rate_limit' => '20M/20M',
            'is_active' => true,
        ];
    }
}
