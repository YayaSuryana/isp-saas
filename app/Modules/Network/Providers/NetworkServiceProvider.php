<?php

namespace App\Modules\Network\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class NetworkServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'network';
    }
}
