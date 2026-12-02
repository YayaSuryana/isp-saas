<?php

namespace App\Modules\Wallet\Providers;

use App\Modules\Wallet\Console\ExpireVouchersCommand;
use App\Modules\Wallet\Console\ReconcileWalletsCommand;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\VoucherBatch;
use App\Modules\Wallet\Policies\ResellerWalletPolicy;
use App\Modules\Wallet\Policies\VoucherBatchPolicy;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;

class WalletServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'wallet';
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(ResellerWallet::class, ResellerWalletPolicy::class);
        Gate::policy(VoucherBatch::class, VoucherBatchPolicy::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ReconcileWalletsCommand::class, ExpireVouchersCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('vouchers:expire')->everyMinute()->withoutOverlapping();
        });
    }
}
