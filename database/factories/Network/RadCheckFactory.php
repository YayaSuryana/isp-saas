<?php

namespace Database\Factories\Network;

use App\Modules\Core\Models\Tenant;
use App\Modules\Network\Models\RadCheck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RadCheck>
 */
class RadCheckFactory extends Factory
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
            'attribute' => 'Cleartext-Password',
            'op' => ':=',
            'value' => fake()->password(8, 12),
        ];
    }
}
