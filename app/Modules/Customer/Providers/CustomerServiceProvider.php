<?php

namespace App\Modules\Customer\Providers;

use App\Modules\Customer\Http\Middleware\EnsurePortalCustomer;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Routing\Router;

class CustomerServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'customer';
    }

    public function boot(): void
    {
        parent::boot();

        // Customer portal screens of every module: ['auth:customer', 'portal'].
        $this->app->make(Router::class)->aliasMiddleware('portal', EnsurePortalCustomer::class);
    }
}
