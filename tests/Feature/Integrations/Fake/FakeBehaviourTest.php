<?php

namespace Tests\Feature\Integrations\Fake;

use App\Modules\Billing\Integrations\FakePaymentGateway;
use App\Modules\Device\Integrations\AcsDevice;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\FakeAcsDriver;
use App\Modules\Device\Integrations\WifiSettings;
use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Modules\Helpdesk\Integrations\OutgoingMessage;
use App\Modules\Network\Integrations\FakeRouterDriver;
use App\Modules\Network\Integrations\QueueRule;
use App\Modules\Network\Integrations\RouterConnection;
use App\Modules\Network\Integrations\RouterDriver;
use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RecordedCall;
use App\Shared\Integrations\RejectedException;
use App\Shared\Integrations\TimeoutException;
use PHPUnit\Framework\AssertionFailedError;
use Tests\TestCase;

/**
 * What only fakes do: record calls, fail on demand, and be slow
 * (decision INT-E). Shared by every fake through FakeBehaviour.
 */
class FakeBehaviourTest extends TestCase
{
    private function router(): RouterConnection
    {
        return new RouterConnection('10.20.1.1', 8728, 'demo', 'rahasia');
    }

    public function test_every_call_is_recorded_with_its_arguments(): void
    {
        /** @var FakeRouterDriver $fake */
        $fake = app(RouterDriver::class);

        $fake->testConnection($this->router());
        $fake->disconnectSession($this->router(), 'nus00007');

        $this->assertCount(2, $fake->calls());
        $this->assertSame(['nus00007'], array_slice($fake->calls('disconnectSession')[0]->arguments, 1));
        $fake->assertCalled('disconnectSession', fn (RecordedCall $call) => $call->arguments[1] === 'nus00007', times: 1);
        $fake->assertNotCalled('setQueue');
    }

    public function test_assertions_fail_when_the_call_is_missing(): void
    {
        $fake = app(RouterDriver::class);

        $this->expectException(AssertionFailedError::class);

        $fake->assertCalled('setQueue');
    }

    public function test_fail_next_throws_once_then_recovers(): void
    {
        /** @var FakeMessageDriver $fake */
        $fake = app(MessageDriver::class);
        $fake->failNext('send');
        $message = OutgoingMessage::whatsApp('081234567890', 'Coba lagi.');

        try {
            $fake->send($message);
            $this->fail('Pengiriman pertama seharusnya timeout.');
        } catch (TimeoutException) {
        }

        $this->assertNotSame('', $fake->send($message)->providerMessageId);
        $this->assertCount(1, $fake->sent());
        $this->assertCount(2, $fake->calls('send'));
    }

    public function test_fail_next_accepts_a_specific_exception(): void
    {
        /** @var FakeAcsDriver $fake */
        $fake = app(AcsDriver::class);
        $fake->addDevice(new AcsDevice('dev-1', 'SN1', 'ZTE', 'F670L'));
        $fake->failNext('reboot', new RejectedException('Ditolak paksa.'));

        $this->expectExceptionObject(new RejectedException('Ditolak paksa.'));

        $fake->reboot('dev-1');
    }

    public function test_fail_always_until_recover(): void
    {
        $fake = new FakePaymentGateway;
        $fake->failAlways();

        try {
            $fake->verifyWebhookSignature('{}', []);
            $this->fail('Seharusnya gagal terhubung.');
        } catch (ConnectionFailedException) {
        }

        $fake->recover();
        $this->assertFalse($fake->verifyWebhookSignature('{}', []));
    }

    public function test_slow_down_really_waits(): void
    {
        /** @var FakeRouterDriver $fake */
        $fake = app(RouterDriver::class);
        $fake->slowDown(150);

        $started = microtime(true);
        $fake->fetchResources($this->router());
        $elapsed = (microtime(true) - $started) * 1000;

        $this->assertGreaterThanOrEqual(150, $elapsed);
    }

    public function test_queued_acs_task_applies_when_device_comes_online(): void
    {
        /** @var FakeAcsDriver $fake */
        $fake = app(AcsDriver::class);
        $fake->addDevice(new AcsDevice('dev-off', 'SN2', 'Huawei', 'HG8245H5'), online: false, ssid: 'Lama');

        $fake->setWifi('dev-off', new WifiSettings('Baru', 'rahasia-123'));
        $this->assertCount(1, $fake->queuedTasks('dev-off'));
        $this->assertSame('Lama', $fake->deviceStatus('dev-off')->ssid);

        $fake->comeOnline('dev-off');

        $this->assertSame('Baru', $fake->deviceStatus('dev-off')->ssid);
        $this->assertSame([], $fake->queuedTasks('dev-off'));
    }

    public function test_router_queues_are_upserted_by_name(): void
    {
        /** @var FakeRouterDriver $fake */
        $fake = app(RouterDriver::class);

        $fake->setQueue($this->router(), new QueueRule('nus00001', '10.10.0.10/32', '20M/20M'));
        $fake->setQueue($this->router(), new QueueRule('nus00001', '10.10.0.10/32', '50M/50M'));

        $this->assertSame(['nus00001'], array_keys($fake->queuesOn('10.20.1.1')));
        $this->assertSame('50M/50M', $fake->queuesOn('10.20.1.1')['nus00001']->maxLimit);
    }

    public function test_fake_is_shared_within_one_test(): void
    {
        $this->assertSame(app(RouterDriver::class), app(RouterDriver::class));
        $this->assertInstanceOf(FakeRouterDriver::class, app(RouterDriver::class));
    }
}
