<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\ReminderRun;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReminderRun>
 */
class ReminderRunFactory extends Factory
{
    protected $model = ReminderRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'run_date' => fake()->unique()->date(),
        ];
    }
}
