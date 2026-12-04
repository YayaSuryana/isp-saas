<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Http\Middleware\EnsureTenantIsAccessible;
use App\Modules\Core\Http\Middleware\KeepTechniciansInField;
use App\Modules\Core\Listeners\RecordLastLogin;
use App\Modules\Core\Listeners\ReportFailedJob;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Core\Policies\BranchPolicy;
use App\Modules\Core\Policies\TenantPolicy;
use App\Modules\Core\Policies\UserPolicy;
use App\Modules\Core\Services\AuditLogTenantBypassRecorder;
use App\Modules\Core\Services\SystemAlerts;
use App\Shared\Providers\ModuleServiceProvider;
use App\Shared\Tenancy\TenantBypassRecorder;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Auth\Events\Login;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class CoreServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'core';
    }

    public function register(): void
    {
        $this->app->singleton(TenantBypassRecorder::class, AuditLogTenantBypassRecorder::class);
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(Login::class, RecordLastLogin::class);
        Event::listen(JobFailed::class, ReportFailedJob::class);
        Event::listen(QueueBusy::class, fn (QueueBusy $event) => Log::critical('Antrean menumpuk.', ['connection' => $event->connection, 'queue' => $event->queue, 'size' => $event->size]));

        // Queue watch for the server (decision ISO-F); per-tenant failures are alerts.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('queue:monitor', ['default', '--max='.SystemAlerts::BUSY_QUEUE_SIZE])->everyFiveMinutes();
        });

        $kernel = $this->app->make(Kernel::class);

        if ($kernel instanceof HttpKernel) {
            $kernel->appendMiddlewareToGroup('web', EnsureTenantIsAccessible::class);
            $kernel->appendMiddlewareToGroup('web', KeepTechniciansInField::class);
        }

        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Gate::define(TenantContext::BYPASS_ABILITY, fn (User $user): bool => $user->isSuperadmin());
    }
}
