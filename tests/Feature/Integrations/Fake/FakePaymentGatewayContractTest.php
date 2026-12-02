<?php

namespace Tests\Feature\Integrations\Fake;

use App\Modules\Billing\Integrations\Charge;
use App\Modules\Billing\Integrations\FakePaymentGateway;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Billing\Integrations\PaymentStatus;
use Tests\Feature\Integrations\Contracts\PaymentGatewayContract;

class FakePaymentGatewayContractTest extends PaymentGatewayContract
{
    private FakePaymentGateway $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = app(PaymentGateway::class);
    }

    protected function gateway(): PaymentGateway
    {
        return $this->fake;
    }

    protected function signedWebhook(Charge $charge, PaymentStatus $status): array
    {
        return $this->fake->webhookFor($charge, $status);
    }
}
