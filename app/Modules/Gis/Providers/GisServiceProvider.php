<?php

namespace App\Modules\Gis\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class GisServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'gis';
    }
}
