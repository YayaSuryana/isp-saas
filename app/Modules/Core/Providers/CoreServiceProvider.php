<?php

namespace App\Modules\Core\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class CoreServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'core';
    }
}
