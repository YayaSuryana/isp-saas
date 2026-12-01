<?php

namespace Database\Factories\Wallet;

use App\Modules\Core\Models\Tenant;
use App\Modules\Network\Models\Router;
use App\Modules\Wallet\Models\HotspotProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HotspotProfile>
 */
class HotspotProfileFactory extends Factory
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
            'router_id' => fn (array $attributes) => Router::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'name' => '1 Hari',
            'price' => 5000,
            'reseller_price' => 4000,
            'shared_users' => 1,
            'rate_limit' => '5M/5M',
            'validity_minutes' => 1440,
        ];
    }
}
