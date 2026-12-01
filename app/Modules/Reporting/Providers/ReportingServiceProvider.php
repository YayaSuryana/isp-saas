<?php

namespace App\Modules\Reporting\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class ReportingServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'reporting';
    }
}
