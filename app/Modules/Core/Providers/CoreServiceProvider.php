<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Services\AuditLogTenantBypassRecorder;
use App\Shared\Providers\ModuleServiceProvider;
use App\Shared\Tenancy\TenantBypassRecorder;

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
}
