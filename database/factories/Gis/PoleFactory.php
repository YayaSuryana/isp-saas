<?php

namespace Database\Factories\Gis;

use App\Modules\Core\Models\Tenant;
use App\Modules\Gis\Models\Pole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pole>
 */
class PoleFactory extends Factory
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
            'code' => fake()->unique()->numerify('TN-#####'),
            'name' => 'Tiang '.fake()->streetName(),
            'location' => sprintf('SRID=4326;POINT(%F %F)', fake()->longitude(106.7, 106.9), fake()->latitude(-6.3, -6.1)),
        ];
    }
}
