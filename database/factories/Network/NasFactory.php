<?php

namespace Database\Factories\Network;

use App\Modules\Core\Models\Tenant;
use App\Modules\Network\Models\Nas;
use App\Modules\Network\Models\Router;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Nas>
 */
class NasFactory extends Factory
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
            'nasname' => fake()->unique()->localIpv4(),
            'shortname' => fake()->unique()->bothify('nas-##??'),
            'type' => 'other',
            'secret' => fake()->password(16, 20),
        ];
    }
}
