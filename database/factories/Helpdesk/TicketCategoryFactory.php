<?php

namespace Database\Factories\Helpdesk;

use App\Modules\Core\Models\Tenant;
use App\Modules\Helpdesk\Models\TicketCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketCategory>
 */
class TicketCategoryFactory extends Factory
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
            'name' => fake()->randomElement(['Gangguan', 'Billing', 'Instalasi']),
        ];
    }
}
