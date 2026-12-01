<?php

namespace Database\Factories\Network;

use App\Modules\Core\Models\Tenant;
use App\Modules\Network\Models\RadGroupCheck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RadGroupCheck>
 */
class RadGroupCheckFactory extends Factory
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
            'groupname' => fake()->unique()->userName(),
            'attribute' => 'Mikrotik-Rate-Limit',
            'op' => '=',
            'value' => '20M/20M',
        ];
    }
}
