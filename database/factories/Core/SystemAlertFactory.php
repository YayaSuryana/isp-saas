<?php

namespace Database\Factories\Core;

use App\Modules\Core\Models\SystemAlert;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemAlert>
 */
class SystemAlertFactory extends Factory
{
    protected $model = SystemAlert::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'type' => 'router_disconnect',
            'title' => 'Sesi PPPoE tidak bisa diputus',
            'dedup_key' => fake()->unique()->uuid(),
            'context' => ['username' => 'budi01'],
            'error' => 'Router 10.0.0.1:8728 tidak bisa dihubungi.',
            'last_seen_at' => now(),
        ];
    }
}
