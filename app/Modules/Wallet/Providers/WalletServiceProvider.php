<?php

namespace App\Modules\Wallet\Providers;

use App\Shared\Providers\ModuleServiceProvider;

class WalletServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'wallet';
    }
}
