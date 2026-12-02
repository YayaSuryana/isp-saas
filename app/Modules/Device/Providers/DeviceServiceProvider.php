<?php

namespace App\Modules\Device\Providers;

use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\FakeAcsDriver;
use App\Shared\Integrations\DriverResolver;
use App\Shared\Providers\ModuleServiceProvider;

class DeviceServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'device';
    }

    /**
     * AcsDriver driver from config/integrations.php (acs.driver). Scoped, so a
     * fake keeps its recorded calls for the whole request or test.
     */
    public function register(): void
    {
        $this->app->scoped(AcsDriver::class, fn ($app) => DriverResolver::make($app, 'acs', [
            'fake' => FakeAcsDriver::class,
        ]));
    }
}
