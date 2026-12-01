<?php

namespace App\Modules\Helpdesk\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class HelpdeskServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'helpdesk';
    }
}
