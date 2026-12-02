<?php

namespace Database\Factories\Wallet;

use App\Modules\Core\Models\Tenant;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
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
            'code' => fake()->unique()->numerify('TRX-WLT-#####'),
            'wallet_id' => fn (array $attributes) => ResellerWallet::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'type' => 'credit',
            'amount' => 100000,
            'balance_after' => 100000,
            'description' => fake()->sentence(),
            'idempotency_key' => fake()->unique()->uuid(),
        ];
    }
}
