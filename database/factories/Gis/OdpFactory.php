<?php

namespace Database\Factories\Gis;

use App\Modules\Core\Models\Tenant;
use App\Modules\Gis\Models\Odc;
use App\Modules\Gis\Models\Odp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Odp>
 */
class OdpFactory extends Factory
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
            'odc_id' => fn (array $attributes) => Odc::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'code' => fake()->unique()->numerify('ODP-#####'),
            'name' => 'ODP '.fake()->streetName(),
            'total_ports' => 16,
            'location' => sprintf('SRID=4326;POINT(%F %F)', fake()->longitude(106.7, 106.9), fake()->latitude(-6.3, -6.1)),
        ];
    }
}
