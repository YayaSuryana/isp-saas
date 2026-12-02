<?php

namespace Database\Factories\Helpdesk;

use App\Modules\Core\Models\Tenant;
use App\Modules\Helpdesk\Models\NotificationBroadcast;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationBroadcast>
 */
class NotificationBroadcastFactory extends Factory
{
    protected $model = NotificationBroadcast::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'kind' => 'billing_reminder',
            'status' => 'completed',
            'batch_size' => 50,
            'batch_delay' => 60,
            'jitter' => 15,
            'max_attempts' => 3,
        ];
    }
}
