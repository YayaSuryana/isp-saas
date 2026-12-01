<?php

namespace Tests\Feature\Schema;

use App\Modules\Reporting\Models\Export;

class ReportingSchemaTest extends SchemaTestCase
{
    public function test_reporting_tables_exist(): void
    {
        $this->assertTablesExist(['exports']);
    }

    public function test_reporting_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([Export::class]);
    }
}
