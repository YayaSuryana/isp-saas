<?php

namespace Database\Factories\Helpdesk;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketAttachment>
 */
class TicketAttachmentFactory extends Factory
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
            'ticket_id' => fn (array $attributes) => Ticket::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'ticket_reply_id' => null,
            'user_id' => fn (array $attributes) => User::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'path' => fn (array $attributes) => "ticket-attachments/{$attributes['tenant_id']}/".fake()->uuid().'.jpg',
            'mime' => 'image/jpeg',
            'size' => fake()->numberBetween(80_000, 900_000),
            'width' => 1600,
            'height' => 1200,
        ];
    }
}
