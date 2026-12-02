<?php

namespace App\Modules\Network\Providers;

use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\RouterDriver;
use App\Shared\Integrations\DriverResolver;
use App\Shared\Providers\ModuleServiceProvider;

class NetworkServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'network';
    }

    /**
     * RouterDriver driver from config/integrations.php (router.driver). Scoped, so a
     * fake keeps its recorded calls for the whole request or test.
     */
    public function register(): void
    {
        $this->app->scoped(RouterDriver::class, fn ($app) => DriverResolver::make($app, 'router', [
            'fake' => FakeRouterDriver::class,
        ]));
    }
}
