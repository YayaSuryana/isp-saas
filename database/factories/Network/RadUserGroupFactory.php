<?php

namespace Database\Factories\Network;

use App\Modules\Core\Models\Tenant;
use App\Modules\Network\Models\RadUserGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RadUserGroup>
 */
class RadUserGroupFactory extends Factory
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
            'username' => fake()->unique()->userName(),
            'groupname' => 'paket-20mbps',
            'priority' => 0,
        ];
    }
}
