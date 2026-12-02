<?php

namespace App\Modules\Network\Providers;

use App\Modules\Customer\Services\InternetServiceChanged;
use App\Modules\Network\Console\MarkVouchersUsedCommand;
use App\Modules\Network\Console\RadiusSyncCommand;
use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Listeners\RemoveExpiredVouchersFromRadius;
use App\Modules\Network\Listeners\SyncInternetServiceToRadius;
use App\Modules\Network\Listeners\SyncVoucherBatchToRadius;
use App\Modules\Wallet\Services\VoucherBatchGenerated;
use App\Modules\Wallet\Services\VouchersExpired;
use App\Shared\Integrations\DriverResolver;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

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

    /**
     * RADIUS provisioning (S3.4): listeners for services and vouchers,
     * radius:sync, and marking vouchers used from radacct every minute.
     */
    public function boot(): void
    {
        parent::boot();

        Event::listen(InternetServiceChanged::class, SyncInternetServiceToRadius::class);
        Event::listen(VoucherBatchGenerated::class, SyncVoucherBatchToRadius::class);
        Event::listen(VouchersExpired::class, RemoveExpiredVouchersFromRadius::class);

        if ($this->app->runningInConsole()) {
            $this->commands([RadiusSyncCommand::class, MarkVouchersUsedCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('radius:mark-vouchers-used')->everyMinute()->withoutOverlapping();
        });
    }
}
