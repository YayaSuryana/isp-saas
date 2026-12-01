<?php

namespace Database\Factories\Device;

use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Device\Models\InventoryItem;
use App\Modules\Device\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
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
            'product_id' => fn (array $attributes) => Product::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'serial_number' => strtoupper(fake()->unique()->bothify('ZTEG########')),
            'mac_address' => fake()->macAddress(),
            'status' => 'in_stock',
            'qty' => 1,
        ];
    }
}
