<?php

namespace Tests\Feature\Integrations\Fake;

use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\RouterConnection;
use App\Modules\Network\Integrations\RouterDriver;
use Tests\Feature\Integrations\Contracts\RouterDriverContract;

class FakeRouterDriverContractTest extends RouterDriverContract
{
    private FakeRouterDriver $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = app(RouterDriver::class);
        $this->fake->requirePassword('10.20.1.1', 'rahasia')
            ->markUnreachable('10.255.255.1')
            ->withActiveSession('10.20.1.1', 'nus00001');
    }

    protected function driver(): RouterDriver
    {
        return $this->fake;
    }

    protected function reachableRouter(): RouterConnection
    {
        return new RouterConnection('10.20.1.1', 8728, 'demo', 'rahasia');
    }

    protected function routerWithWrongPassword(): RouterConnection
    {
        return new RouterConnection('10.20.1.1', 8728, 'demo', 'salah');
    }

    protected function unreachableRouter(): RouterConnection
    {
        return new RouterConnection('10.255.255.1', 8728, 'demo', 'rahasia');
    }

    protected function usernameWithActiveSession(): string
    {
        return 'nus00001';
    }
}
