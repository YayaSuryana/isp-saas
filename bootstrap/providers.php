<?php

use App\Providers\AppServiceProvider;
use App\Shared\Providers\ModulesServiceProvider;
use App\Shared\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    TenancyServiceProvider::class,
    ModulesServiceProvider::class,
];
