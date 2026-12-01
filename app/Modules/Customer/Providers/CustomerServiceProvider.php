<?php

namespace App\Modules\Customer\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class CustomerServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'customer';
    }
}
