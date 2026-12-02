<?php

namespace App\Modules\Billing\Providers;

use App\Modules\Billing\Console\BillingIsolateCommand;
use App\Modules\Billing\Console\BillingRemindCommand;
use App\Modules\Billing\Console\BillingRunCommand;
use App\Modules\Billing\Integrations\FakePaymentGateway;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Billing\Listeners\RestoreServiceAfterPayment;
use App\Modules\Billing\Services\InvoicePaid;
use App\Shared\Integrations\DriverResolver;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

class BillingServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'billing';
    }

    /**
     * PaymentGateway driver from config/integrations.php (payment.driver). Scoped, so a
     * fake keeps its recorded calls for the whole request or test.
     */
    public function register(): void
    {
        $this->app->scoped(PaymentGateway::class, fn ($app) => DriverResolver::make($app, 'payment', [
            'fake' => FakePaymentGateway::class,
        ]));
    }

    /**
     * billing:run, queued daily at 00:15 WIB. That is after midnight in WIB,
     * WITA and WIT, so every tenant's "today" is already the new day.
     * billing:isolate every 15 minutes: each tenant runs once a day after
     * its own isolation_time, and catches up if the scheduler was down.
     * billing:remind the same way after reminder_time.
     */
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([BillingRunCommand::class, BillingIsolateCommand::class, BillingRemindCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('billing:run')->dailyAt('00:15')->timezone('Asia/Jakarta')->withoutOverlapping();
            $schedule->command('billing:isolate')->everyFifteenMinutes()->withoutOverlapping();
            $schedule->command('billing:remind')->everyFifteenMinutes()->withoutOverlapping();
        });

        Event::listen(InvoicePaid::class, RestoreServiceAfterPayment::class);
    }
}
