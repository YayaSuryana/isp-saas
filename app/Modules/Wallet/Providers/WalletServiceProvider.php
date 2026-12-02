<?php

namespace App\Modules\Wallet\Providers;

use App\Modules\Wallet\Console\ExpireVouchersCommand;
use App\Modules\Wallet\Console\ReconcileWalletsCommand;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class WalletServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'wallet';
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([ReconcileWalletsCommand::class, ExpireVouchersCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('vouchers:expire')->everyMinute()->withoutOverlapping();
        });
    }
}
