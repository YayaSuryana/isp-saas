<?php

namespace Tests\Feature\Schema;

use App\Modules\Customer\Models\InternetService;
use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\Nas;
use App\Modules\Network\Models\RadAcct;
use App\Modules\Network\Models\RadCheck;
use App\Modules\Network\Models\RadGroupCheck;
use App\Modules\Network\Models\RadGroupReply;
use App\Modules\Network\Models\RadPostAuth;
use App\Modules\Network\Models\RadReply;
use App\Modules\Network\Models\RadUserGroup;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;

class NetworkSchemaTest extends SchemaTestCase
{
    public function test_network_tables_exist(): void
    {
        $this->assertTablesExist([
            'routers', 'router_profiles', 'ip_pools',
            'radcheck', 'radreply', 'radgroupcheck', 'radgroupreply', 'radusergroup', 'radacct', 'radpostauth', 'nas',
        ]);
    }

    public function test_network_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([
            Router::class, RouterProfile::class, IpPool::class,
            RadCheck::class, RadReply::class, RadGroupCheck::class, RadGroupReply::class, RadUserGroup::class,
            RadAcct::class, RadPostAuth::class, Nas::class,
        ]);
    }

    public function test_router_api_password_is_encrypted_at_rest(): void
    {
        $router = Router::factory()->create(['api_password' => 'rahasia']);

        $this->assertNotSame('rahasia', $router->getRawOriginal('api_password'));
        $this->assertSame('rahasia', $router->fresh()->api_password);
    }

    public function test_radius_triggers_fill_tenant_id_from_service_username(): void
    {
        $service = InternetService::factory()->create();

        $session = RadAcct::factory()->create(['username' => $service->username]);
        $login = RadPostAuth::factory()->create(['username' => $service->username]);
        $unknown = RadAcct::factory()->create(['username' => 'tidak-terdaftar']);

        $this->assertSame($service->tenant_id, $session->fresh()->tenant_id);
        $this->assertSame($service->tenant_id, $login->fresh()->tenant_id);
        $this->assertNull($unknown->fresh()->tenant_id);
    }
}
