<?php

namespace Tests\Feature\Integrations\Fake;

use App\Modules\Billing\Integrations\FakePaymentGateway;
use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\FakeAcsDriver;
use App\Modules\Device\Integrations\GenieAcsDriver;
use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\RouterDriver;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Driver per integration comes from config/integrations.php, default fake
 * (decision INT-D); an unknown name fails with a clear message.
 */
class DriverSelectionTest extends TestCase
{
    /**
     * @return array<string, array{string, class-string, class-string, string}>
     */
    public static function integrations(): array
    {
        return [
            'router' => ['router', RouterDriver::class, FakeRouterDriver::class, 'fake'],
            'acs' => ['acs', AcsDriver::class, FakeAcsDriver::class, 'fake, genieacs'],
            'message' => ['message', MessageDriver::class, FakeMessageDriver::class, 'fake'],
            'payment' => ['payment', PaymentGateway::class, FakePaymentGateway::class, 'fake'],
        ];
    }

    #[DataProvider('integrations')]
    public function test_fake_is_the_default(string $key, string $interface, string $fake, string $choices): void
    {
        $this->assertSame('fake', config("integrations.{$key}.driver"));
        $this->assertInstanceOf($fake, app($interface));
    }

    #[DataProvider('integrations')]
    public function test_unknown_driver_fails_clearly(string $key, string $interface, string $fake, string $choices): void
    {
        config(["integrations.{$key}.driver" => 'mikrotik-asli']);
        app()->forgetScopedInstances();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Driver integrasi "mikrotik-asli" untuk '.$key.' tidak dikenal. Pilihan: '.$choices.'.');

        app($interface);
    }

    public function test_genieacs_driver_is_selectable(): void
    {
        config(['integrations.acs.driver' => 'genieacs']);
        app()->forgetScopedInstances();

        $this->assertInstanceOf(GenieAcsDriver::class, app(AcsDriver::class));
    }
}
