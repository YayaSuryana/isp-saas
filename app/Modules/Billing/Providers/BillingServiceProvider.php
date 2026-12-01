<?php

namespace App\Modules\Billing\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class BillingServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'billing';
    }
}
