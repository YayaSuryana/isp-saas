<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\CashAccount;
use App\Modules\Billing\Models\CashTransaction;
use App\Modules\Billing\Models\FinanceCategory;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashTransaction>
 */
class CashTransactionFactory extends Factory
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
            'cash_account_id' => fn (array $attributes) => CashAccount::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'finance_category_id' => fn (array $attributes) => FinanceCategory::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'type' => 'income',
            'amount' => 100000,
            'description' => fake()->sentence(),
        ];
    }
}
