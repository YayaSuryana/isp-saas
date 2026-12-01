<?php

namespace Database\Factories\Helpdesk;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Tenant;
use App\Modules\Helpdesk\Models\Gamas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gamas>
 */
class GamasFactory extends Factory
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
            'area_id' => fn (array $attributes) => Area::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'title' => 'Gangguan '.fake()->streetName(),
            'description' => fake()->sentence(),
            'status' => 'open',
            'start_time' => now(),
            'estimated_resolve_time' => now()->addHours(4),
        ];
    }
}
