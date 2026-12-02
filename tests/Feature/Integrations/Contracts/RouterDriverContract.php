<?php

namespace Tests\Feature\Integrations\Contracts;

use App\Modules\Network\Integrations\ConnectionResult;
use App\Modules\Network\Integrations\IpPool;
use App\Modules\Network\Integrations\PppProfile;
use App\Modules\Network\Integrations\QueueRule;
use App\Modules\Network\Integrations\RouterConnection;
use App\Modules\Network\Integrations\RouterDriver;
use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RejectedException;
use Tests\TestCase;

/**
 * Behaviour every RouterDriver must have (docs/integrasi.md). A driver test
 * extends this class and supplies the hooks; a real driver points them at a
 * lab router and skips when its credentials are not set.
 */
abstract class RouterDriverContract extends TestCase
{
    abstract protected function driver(): RouterDriver;

    abstract protected function reachableRouter(): RouterConnection;

    /**
     * Same router, wrong password.
     */
    abstract protected function routerWithWrongPassword(): RouterConnection;

    abstract protected function unreachableRouter(): RouterConnection;

    /**
     * A username with an active PPPoE session on reachableRouter().
     */
    abstract protected function usernameWithActiveSession(): string;

    public function test_connection_reports_identity_version_and_latency(): void
    {
        $result = $this->driver()->testConnection($this->reachableRouter());

        $this->assertInstanceOf(ConnectionResult::class, $result);
        $this->assertNotSame('', $result->identity);
        $this->assertNotSame('', $result->version);
        $this->assertGreaterThanOrEqual(0, $result->latencyMilliseconds);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->expectException(RejectedException::class);

        $this->driver()->testConnection($this->routerWithWrongPassword());
    }

    public function test_unreachable_router_fails_to_connect(): void
    {
        $this->expectException(ConnectionFailedException::class);

        $this->driver()->fetchResources($this->unreachableRouter());
    }

    public function test_resources_are_within_range(): void
    {
        $resources = $this->driver()->fetchResources($this->reachableRouter());

        $this->assertGreaterThanOrEqual(0, $resources->cpuLoadPercent);
        $this->assertLessThanOrEqual(100, $resources->cpuLoadPercent);
        $this->assertGreaterThan(0, $resources->totalMemoryBytes);
        $this->assertLessThanOrEqual($resources->totalMemoryBytes, $resources->freeMemoryBytes);
        $this->assertGreaterThanOrEqual(0, $resources->uptimeSeconds);
        $this->assertNotSame('', $resources->version);
    }

    public function test_profiles_and_pools_have_names_and_unique_ids(): void
    {
        $profiles = $this->driver()->listProfiles($this->reachableRouter());
        $pools = $this->driver()->listIpPools($this->reachableRouter());

        $this->assertContainsOnlyInstancesOf(PppProfile::class, $profiles);
        $this->assertContainsOnlyInstancesOf(IpPool::class, $pools);
        $this->assertNotEmpty($profiles);
        $this->assertNotEmpty($pools);

        foreach ([$profiles, $pools] as $items) {
            $ids = array_map(fn ($item) => $item->mikrotikId, $items);
            $this->assertSame(array_unique($ids), $ids);
            $this->assertNotContains('', array_map(fn ($item) => $item->name, $items));
        }
    }

    public function test_set_queue_is_idempotent(): void
    {
        $rule = new QueueRule('contract-test-queue', '10.10.0.250/32', '10M/10M');

        $this->driver()->setQueue($this->reachableRouter(), $rule);
        $this->driver()->setQueue($this->reachableRouter(), $rule);
        $this->driver()->setQueue($this->reachableRouter(), new QueueRule('contract-test-queue', '10.10.0.250/32', '20M/20M'));

        $this->addToAssertionCount(1);
    }

    public function test_disconnect_reports_whether_a_session_was_removed(): void
    {
        $router = $this->reachableRouter();
        $username = $this->usernameWithActiveSession();

        $this->assertTrue($this->driver()->disconnectSession($router, $username));
        $this->assertFalse($this->driver()->disconnectSession($router, $username));
        $this->assertFalse($this->driver()->disconnectSession($router, 'contract-no-such-user'));
    }
}
