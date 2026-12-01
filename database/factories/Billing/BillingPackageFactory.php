<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillingPackage>
 */
class BillingPackageFactory extends Factory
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
            'name' => 'Paket '.fake()->numberBetween(10, 100).' Mbps',
            'category' => 'ftth',
            'price' => fake()->randomElement([150000, 200000, 300000]),
            'tax_percentage' => 11,
        ];
    }
}
