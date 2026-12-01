<?php

namespace Database\Factories\Helpdesk;

use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\Customer;
use App\Modules\Helpdesk\Models\NotificationLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationLog>
 */
class NotificationLogFactory extends Factory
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
            'customer_id' => fn (array $attributes) => Customer::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'channel' => 'whatsapp',
            'template' => 'invoice_reminder',
            'payload' => ['message' => fake()->sentence()],
            'status' => 'queued',
            'attempts' => 0,
        ];
    }
}
