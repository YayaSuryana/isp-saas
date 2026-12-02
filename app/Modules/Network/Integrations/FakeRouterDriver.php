<?php

namespace App\Modules\Network\Integrations;

use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\FakeBehaviour;
use App\Shared\Integrations\RejectedException;

/**
 * In-memory RouterDriver for development and tests.
 *
 * By default every router answers with the same sample data, so screens
 * work without a MikroTik. Tests narrow that down: markUnreachable(),
 * requirePassword(), withProfiles(), withIpPools(), withActiveSession().
 */
class FakeRouterDriver implements RouterDriver
{
    use FakeBehaviour;

    /** @var array<string, true> */
    private array $unreachableHosts = [];

    /** @var array<string, string> host => password */
    private array $passwords = [];

    /** @var array<string, list<PppProfile>> */
    private array $profiles = [];

    /** @var array<string, list<IpPool>> */
    private array $pools = [];

    /** @var array<string, array<string, true>> host => usernames online */
    private array $sessions = [];

    /** @var array<string, array<string, QueueRule>> host => queue name => rule */
    private array $queues = [];

    public function markUnreachable(string $host): static
    {
        $this->unreachableHosts[$host] = true;

        return $this;
    }

    public function requirePassword(string $host, string $password): static
    {
        $this->passwords[$host] = $password;

        return $this;
    }

    /**
     * @param  list<PppProfile>  $profiles
     */
    public function withProfiles(string $host, array $profiles): static
    {
        $this->profiles[$host] = $profiles;

        return $this;
    }

    /**
     * @param  list<IpPool>  $pools
     */
    public function withIpPools(string $host, array $pools): static
    {
        $this->pools[$host] = $pools;

        return $this;
    }

    public function withActiveSession(string $host, string $username): static
    {
        $this->sessions[$host][$username] = true;

        return $this;
    }

    /**
     * @return array<string, QueueRule> queue name => rule
     */
    public function queuesOn(string $host): array
    {
        return $this->queues[$host] ?? [];
    }

    public function testConnection(RouterConnection $connection): ConnectionResult
    {
        $this->record(__FUNCTION__, [$connection]);
        $this->connect($connection);

        return new ConnectionResult('Fake-'.$connection->host, '7.14.3', 1);
    }

    public function fetchResources(RouterConnection $connection): RouterResources
    {
        $this->record(__FUNCTION__, [$connection]);
        $this->connect($connection);

        return new RouterResources(12, 1073741824, 805306368, 864000, 'CCR2004-16G-2S+', '7.14.3');
    }

    public function listProfiles(RouterConnection $connection): array
    {
        $this->record(__FUNCTION__, [$connection]);
        $this->connect($connection);

        return $this->profiles[$connection->host] ?? [
            new PppProfile('*1', 'default'),
            new PppProfile('*2', 'HF-20M', '10.10.0.1', 'pool-pppoe', '20M/20M'),
            new PppProfile('*3', 'HF-50M', '10.10.0.1', 'pool-pppoe', '50M/50M'),
            new PppProfile('*4', 'HF-100M', '10.10.0.1', 'pool-pppoe', '100M/100M'),
            new PppProfile('*5', 'isolir', '10.99.0.1', 'pool-isolir', '256k/256k'),
        ];
    }

    public function listIpPools(RouterConnection $connection): array
    {
        $this->record(__FUNCTION__, [$connection]);
        $this->connect($connection);

        return $this->pools[$connection->host] ?? [
            new IpPool('*1', 'pool-pppoe', '10.10.0.2-10.10.3.254'),
            new IpPool('*2', 'pool-isolir', '10.99.0.2-10.99.0.254'),
        ];
    }

    public function setQueue(RouterConnection $connection, QueueRule $rule): void
    {
        $this->record(__FUNCTION__, [$connection, $rule]);
        $this->connect($connection);

        $this->queues[$connection->host][$rule->name] = $rule;
    }

    public function disconnectSession(RouterConnection $connection, string $username): bool
    {
        $this->record(__FUNCTION__, [$connection, $username]);
        $this->connect($connection);

        if (! isset($this->sessions[$connection->host][$username])) {
            return false;
        }

        unset($this->sessions[$connection->host][$username]);

        return true;
    }

    private function connect(RouterConnection $connection): void
    {
        if (isset($this->unreachableHosts[$connection->host])) {
            throw new ConnectionFailedException("Router {$connection->host}:{$connection->port} tidak bisa dihubungi.");
        }

        if (isset($this->passwords[$connection->host]) && $this->passwords[$connection->host] !== $connection->password) {
            throw new RejectedException("Router {$connection->host} menolak login {$connection->username}.");
        }
    }
}
