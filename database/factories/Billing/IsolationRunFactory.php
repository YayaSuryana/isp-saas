<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\IsolationRun;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IsolationRun>
 */
class IsolationRunFactory extends Factory
{
    protected $model = IsolationRun::class;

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
