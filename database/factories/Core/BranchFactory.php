<?php

namespace Database\Factories\Core;

use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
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
            'name' => fake()->city(),
            'code' => fake()->unique()->numerify('BR-#####'),
            'is_active' => true,
            'is_main' => false,
        ];
    }
}
