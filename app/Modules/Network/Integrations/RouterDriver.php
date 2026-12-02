<?php

namespace App\Modules\Network\Integrations;

use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RejectedException;
use App\Shared\Integrations\TimeoutException;

/**
 * MikroTik RouterOS API (KAK Modul 2). Contract in docs/integrasi.md,
 * checked by RouterDriverContract. Every method takes the connection of
 * one router (a row in `routers`); a driver keeps no per-router state.
 *
 * Every method may throw ConnectionFailedException, TimeoutException,
 * or RejectedException (wrong credentials).
 */
interface RouterDriver
{
    /**
     * @throws ConnectionFailedException|TimeoutException|RejectedException
     */
    public function testConnection(RouterConnection $connection): ConnectionResult;

    /**
     * CPU, memory, and uptime (/system/resource).
     */
    public function fetchResources(RouterConnection $connection): RouterResources;

    /**
     * PPP profiles on the router, for syncing into router_profiles.
     *
     * @return list<PppProfile>
     */
    public function listProfiles(RouterConnection $connection): array;

    /**
     * IP pools on the router, for syncing into ip_pools.
     *
     * @return list<IpPool>
     */
    public function listIpPools(RouterConnection $connection): array;

    /**
     * Creates the simple queue, or updates the one with the same name.
     * Idempotent: the same rule twice leaves one queue.
     */
    public function setQueue(RouterConnection $connection, QueueRule $rule): void;

    /**
     * Removes the active PPPoE/Hotspot session of the username.
     *
     * @return bool true when a session was removed, false when there was none
     */
    public function disconnectSession(RouterConnection $connection, string $username): bool;
}
