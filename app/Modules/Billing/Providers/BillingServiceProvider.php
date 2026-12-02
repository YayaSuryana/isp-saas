<?php

namespace App\Modules\Billing\Providers;

use App\Modules\Billing\Integrations\FakePaymentGateway;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Shared\Integrations\DriverResolver;
use App\Shared\Providers\ModuleServiceProvider;

class BillingServiceProvider extends ModuleServiceProvider
{
    public function slug(): string
    {
        return 'billing';
    }

    /**
     * PaymentGateway driver from config/integrations.php (payment.driver). Scoped, so a
     * fake keeps its recorded calls for the whole request or test.
     */
    public function register(): void
    {
        $this->app->scoped(PaymentGateway::class, fn ($app) => DriverResolver::make($app, 'payment', [
            'fake' => FakePaymentGateway::class,
        ]));
    }
}
