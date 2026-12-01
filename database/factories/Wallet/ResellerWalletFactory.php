<?php

namespace Database\Factories\Wallet;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Wallet\Models\ResellerWallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResellerWallet>
 */
class ResellerWalletFactory extends Factory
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
            'code' => fake()->unique()->numerify('RSL-#####'),
            'user_id' => fn (array $attributes) => User::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'balance' => 0,
        ];
    }
}
