<?php

namespace Database\Factories\Wallet;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\VoucherBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoucherBatch>
 */
class VoucherBatchFactory extends Factory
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
            'user_id' => fn (array $attributes) => User::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'hotspot_profile_id' => fn (array $attributes) => HotspotProfile::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'qty' => 10,
            'total_price' => 40000,
        ];
    }
}
