<?php

namespace Database\Factories\Device;

use App\Modules\Core\Models\Tenant;
use App\Modules\Device\Models\Brand;
use App\Modules\Device\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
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
            'brand_id' => fn (array $attributes) => Brand::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'name' => strtoupper(fake()->bothify('F###')),
            'type' => 'ont',
            'has_serial_number' => true,
        ];
    }
}
