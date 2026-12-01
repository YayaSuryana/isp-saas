<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\CashAccount;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashAccount>
 */
class CashAccountFactory extends Factory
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
            'branch_id' => fn (array $attributes) => Branch::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'name' => 'Kas Utama',
            'balance' => 0,
            'is_default' => false,
            'is_active' => true,
        ];
    }
}
