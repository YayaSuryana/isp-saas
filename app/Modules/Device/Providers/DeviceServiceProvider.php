<?php

namespace App\Modules\Device\Providers;

use App\Modules\Device\Console\AcsSyncCommand;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\FakeAcsDriver;
use App\Modules\Device\Integrations\GenieAcsDriver;
use App\Modules\Device\Integrations\GenieAcsParameters;
use App\Modules\Device\Jobs\SyncAcsDevices;
use App\Shared\Integrations\DriverResolver;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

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
        $this->app->bind(GenieAcsDriver::class, fn ($app) => new GenieAcsDriver(
            $app['config']->get('integrations.acs.genieacs'),
            GenieAcsParameters::fromConfig(),
        ));

        $this->app->scoped(AcsDriver::class, fn ($app) => DriverResolver::make($app, 'acs', [
            'fake' => FakeAcsDriver::class,
            'genieacs' => GenieAcsDriver::class,
        ]));
    }

    /**
     * acs:sync, and the GenieACS device sync queued every 10 minutes
     * (the online window of decision ACS-D).
     */
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([AcsSyncCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new SyncAcsDevices)->everyTenMinutes()->name('acs-sync')->withoutOverlapping();
        });
    }
}
