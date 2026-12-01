<?php

namespace Tests\Feature\Schema;

use App\Modules\Gis\Models\CustomerMap;
use App\Modules\Gis\Models\Odc;
use App\Modules\Gis\Models\Odp;
use App\Modules\Gis\Models\Pole;
use Illuminate\Support\Facades\DB;

class GisSchemaTest extends SchemaTestCase
{
    private const SPATIAL_TABLES = ['poles', 'odcs', 'odps', 'customer_maps'];

    public function test_gis_tables_exist(): void
    {
        $this->assertTablesExist(self::SPATIAL_TABLES);
    }

    public function test_gis_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([Pole::class, Odc::class, Odp::class, CustomerMap::class]);
    }

    public function test_location_columns_are_geography_points_with_gist_index(): void
    {
        foreach (self::SPATIAL_TABLES as $table) {
            $columnType = DB::scalar(
                "SELECT format_type(atttypid, atttypmod) FROM pg_attribute WHERE attrelid = ?::regclass AND attname = 'location'",
                [$table],
            );
            $hasGistIndex = DB::table('pg_indexes')
                ->where('tablename', $table)
                ->where('indexdef', 'like', '%USING gist (location)%')
                ->exists();

            $this->assertSame('geography(Point,4326)', $columnType, $table);
            $this->assertTrue($hasGistIndex, "{$table}.location belum punya indeks GIST.");
        }
    }

    public function test_customer_map_can_exist_without_odp(): void
    {
        $this->assertModelExists(CustomerMap::factory()->create(['odp_id' => null]));
    }
}
