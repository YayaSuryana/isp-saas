<?php

namespace App\Modules\Device\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class DeviceServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'device';
    }
}
