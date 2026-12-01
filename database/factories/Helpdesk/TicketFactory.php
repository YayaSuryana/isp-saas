<?php

namespace Database\Factories\Helpdesk;

use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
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
            'code' => fake()->unique()->numerify('TKT-#####'),
            'branch_id' => fn (array $attributes) => Branch::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'customer_id' => fn (array $attributes) => Customer::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'category_id' => fn (array $attributes) => TicketCategory::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'assigned_to' => fn (array $attributes) => User::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'subject' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => 'medium',
            'status' => 'open',
        ];
    }
}
