<?php

namespace App\Modules\Reporting\Providers;

use App\Modules\Reporting\Console\PruneExportsCommand;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class ReportingServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'reporting';
    }

    /**
     * Old export files are removed daily (decision EXP-D).
     */
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([PruneExportsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('reporting:prune-exports')->dailyAt('02:30')->withoutOverlapping();
        });
    }
}
