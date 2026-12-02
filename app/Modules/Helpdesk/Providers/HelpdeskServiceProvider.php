<?php

namespace App\Modules\Helpdesk\Providers;

use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Shared\Integrations\DriverResolver;
use App\Shared\Providers\ModuleServiceProvider;

class HelpdeskServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'helpdesk';
    }

    /**
     * MessageDriver driver from config/integrations.php (message.driver). Scoped, so a
     * fake keeps its recorded calls for the whole request or test.
     */
    public function register(): void
    {
        $this->app->scoped(MessageDriver::class, fn ($app) => DriverResolver::make($app, 'message', [
            'fake' => FakeMessageDriver::class,
        ]));
    }
}
