<?php

namespace Database\Factories\Network;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Network\Models\Router;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Router>
 */
class RouterFactory extends Factory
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
            'branch_id' => fn (array $attributes) => Branch::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'area_id' => fn (array $attributes) => Area::factory()->state(['tenant_id' => $attributes['tenant_id'], 'branch_id' => $attributes['branch_id']]),
            'name' => 'RTR-'.fake()->unique()->numerify('###'),
            'ip_address' => fake()->localIpv4(),
            'api_port' => 8728,
            'api_user' => 'admin',
            'api_password' => fake()->password(),
            'status' => 'online',
        ];
    }
}
