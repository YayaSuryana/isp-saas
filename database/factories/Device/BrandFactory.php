<?php

namespace Database\Factories\Device;

use App\Modules\Core\Models\Tenant;
use App\Modules\Device\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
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
            'name' => fake()->randomElement(['ZTE', 'Huawei', 'Fiberhome']),
        ];
    }
}
