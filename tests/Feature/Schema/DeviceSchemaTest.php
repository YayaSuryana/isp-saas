<?php

namespace Tests\Feature\Schema;

use App\Modules\Device\Models\AcsDevice;
use App\Modules\Device\Models\Brand;
use App\Modules\Device\Models\InventoryItem;
use App\Modules\Device\Models\ItemAssignment;
use App\Modules\Device\Models\Product;

class DeviceSchemaTest extends SchemaTestCase
{
    public function test_device_tables_exist(): void
    {
        $this->assertTablesExist(['brands', 'products', 'inventory_items', 'item_assignments', 'acs_devices']);
    }

    public function test_device_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([
            Brand::class, Product::class, InventoryItem::class, ItemAssignment::class, AcsDevice::class,
        ]);
    }
}
