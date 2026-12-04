<?php

namespace App\Modules\Helpdesk\Providers;

use App\Modules\Helpdesk\Console\ResumeBroadcastsCommand;
use App\Modules\Helpdesk\Http\Middleware\EnsureFieldUser;
use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Shared\Integrations\DriverResolver;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;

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

    /**
     * Broadcast watchdog every minute (decision NTF-E); `field` middleware
     * for the technician screens (S4.7).
     */
    public function boot(): void
    {
        $this->app->make(Router::class)->aliasMiddleware('field', EnsureFieldUser::class);

        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([ResumeBroadcastsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('helpdesk:broadcasts-resume')->everyMinute()->withoutOverlapping();
        });
    }
}
