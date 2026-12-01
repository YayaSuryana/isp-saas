<?php

namespace Database\Factories\Wallet;

use App\Modules\Core\Models\Tenant;
use App\Modules\Wallet\Models\Voucher;
use App\Modules\Wallet\Models\VoucherBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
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
            'batch_id' => fn (array $attributes) => VoucherBatch::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'username' => fake()->unique()->bothify('v??????##'),
            'password' => fake()->numerify('######'),
            'status' => 'unused',
        ];
    }
}
