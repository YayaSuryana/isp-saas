<?php

namespace Database\Factories\Device;

use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Device\Models\InventoryItem;
use App\Modules\Device\Models\ItemAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemAssignment>
 */
class ItemAssignmentFactory extends Factory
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
            'inventory_item_id' => fn (array $attributes) => InventoryItem::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'internet_service_id' => fn (array $attributes) => InternetService::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'assigned_at' => now(),
        ];
    }
}
