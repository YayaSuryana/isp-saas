<?php

namespace App\Shared\Providers;

use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\LogTenantBypassRecorder;
use App\Shared\Tenancy\TenantAwareUserProvider;
use App\Shared\Tenancy\TenantBypassRecorder;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(BranchContext::class);
        $this->app->singletonIf(TenantBypassRecorder::class, LogTenantBypassRecorder::class);
    }

    public function boot(): void
    {
        Auth::provider('tenant-eloquent', function (Application $app, array $config): TenantAwareUserProvider {
            return new TenantAwareUserProvider($app['hash'], $config['model']);
        });
    }
}
