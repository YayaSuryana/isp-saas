<?php

namespace Database\Factories\Core;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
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
            'group' => 'billing',
            'key' => fake()->unique()->slug(2),
            'value' => '0',
            'type' => 'string',
            'is_public' => false,
        ];
    }
}
