<?php

namespace Database\Factories\Core;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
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
            'name' => fake()->streetName(),
            'code' => fake()->unique()->numerify('AR-#####'),
            'is_active' => true,
        ];
    }
}
