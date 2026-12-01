<?php

namespace Tests\Feature\Schema;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;

class CustomerSchemaTest extends SchemaTestCase
{
    public function test_customer_tables_exist(): void
    {
        $this->assertTablesExist(['customers', 'internet_services']);
    }

    public function test_customer_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([Customer::class, InternetService::class]);
    }

    public function test_service_username_is_unique_across_tenants(): void
    {
        $existing = InternetService::factory()->create();

        $this->assertQueryRejected(
            fn () => InternetService::factory()->create(['username' => $existing->username]),
            'internet_services_username_unique',
        );
    }
}
