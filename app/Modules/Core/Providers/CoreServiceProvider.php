<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Listeners\RecordLastLogin;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\AuditLogTenantBypassRecorder;
use App\Shared\Providers\ModuleServiceProvider;
use App\Shared\Tenancy\TenantBypassRecorder;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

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

        Gate::define(TenantContext::BYPASS_ABILITY, function (User $user): bool {
            return app(TenantContext::class)->run((int) $user->tenant_id, function () use ($user): bool {
                $user->unsetRelation('roles');

                return $user->hasRole(SystemRole::Superadmin->value);
            });
        });
    }
}
