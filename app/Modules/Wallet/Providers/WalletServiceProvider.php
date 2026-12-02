<?php

namespace App\Modules\Wallet\Providers;

use App\Modules\Wallet\Console\ReconcileWalletsCommand;
use App\Shared\Providers\ModuleServiceProvider;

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
            $this->commands([ReconcileWalletsCommand::class]);
        }
    }
}
