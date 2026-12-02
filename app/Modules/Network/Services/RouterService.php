<?php

namespace App\Modules\Network\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Core\Services\PlanResource;
use App\Modules\Core\Services\TenantPlanLimits;
use App\Modules\Customer\Services\InternetServiceDirectory;
use App\Modules\Network\Integrations\IpPool as DriverIpPool;
use App\Modules\Network\Integrations\PppProfile;
use App\Modules\Network\Integrations\RouterConnection;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use App\Shared\Integrations\IntegrationException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Routers of the active tenant (UI Services session): create within
 * max_routers, change, delete, test the API connection, and pull PPP
 * profiles and IP pools from the router through RouterDriver. The nas row
 * follows the router model (S3.4).
 */
class RouterService
{
    public const STATUS_UNKNOWN = 'unknown';

    public const STATUS_ONLINE = 'online';

    public const STATUS_OFFLINE = 'offline';

    public function __construct(
        private TenantPlanLimits $limits,
        private TenantContext $tenantContext,
        private RouterDriver $driver,
        private RadiusProvisioner $radius,
        private InternetServiceDirectory $services,
        private AuditTrail $audit,
    ) {}

    /**
     * @param  array{branch_id: int, area_id: int, name: string, ip_address: string, api_port: int, api_user: string, api_password: string}  $attributes
     */
    public function create(array $attributes): Router
    {
        return $this->limits->createWithinLimit(
            PlanResource::Routers,
            fn (): int => DB::table('routers')->where('tenant_id', $this->tenantContext->id())->whereNull('deleted_at')->count(),
            function () use ($attributes): Router {
                $router = Router::query()->create([...$attributes, 'status' => self::STATUS_UNKNOWN]);
                $this->audit->created($router);

                return $router;
            },
        );
    }

    /**
     * An empty api_password keeps the stored one.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Router $router, array $attributes): void
    {
        if (($attributes['api_password'] ?? '') === '') {
            unset($attributes['api_password']);
        }

        $this->audit->saveChanges($router, $attributes);
    }

    /**
     * Soft delete; refused while services that have not stopped use it.
     *
     * @throws RuntimeException
     */
    public function delete(Router $router): void
    {
        $running = $this->services->countsByRouter()[$router->id]['running'] ?? 0;

        if ($running > 0) {
            throw new RuntimeException("{$router->name} masih dipakai {$running} layanan yang belum berhenti. Pindahkan atau hentikan layanannya dulu.");
        }

        $router->delete();
        $this->audit->deleted($router);
    }

    /**
     * Connection test plus resources; the result is kept on the router
     * (status, last_ping_at, stats) so the list shows the last known state.
     *
     * @return array{ok: bool, message: ?string}
     */
    public function test(Router $router): array
    {
        $connection = $this->connection($router);

        try {
            $result = $this->driver->testConnection($connection);
            $resources = $this->driver->fetchResources($connection);
        } catch (IntegrationException $exception) {
            $router->forceFill([
                'status' => self::STATUS_OFFLINE,
                'last_ping_at' => now(),
                'stats' => ['error' => $exception->getMessage()],
            ])->save();

            return ['ok' => false, 'message' => $exception->getMessage()];
        }

        $router->forceFill([
            'status' => self::STATUS_ONLINE,
            'last_ping_at' => now(),
            'stats' => [
                'identity' => $result->identity,
                'version' => $result->version,
                'latency_ms' => $result->latencyMilliseconds,
                'cpu_percent' => $resources->cpuLoadPercent,
                'memory_total' => $resources->totalMemoryBytes,
                'memory_free' => $resources->freeMemoryBytes,
                'uptime_seconds' => $resources->uptimeSeconds,
                'board' => $resources->boardName,
            ],
        ])->save();

        return ['ok' => true, 'message' => null];
    }

    /**
     * Pulls PPP profiles and IP pools from the router (decision NET-A).
     * Profiles match on mikrotik_id, or on name when the stored profile has
     * no id yet; profiles gone from the router are deactivated, not deleted,
     * because services still point at them. IP pools are mirrored. RADIUS is
     * synced again afterwards, since group names and rate limits come from
     * the profiles.
     *
     * @return array{profiles: int, deactivated: int, pools: int}
     *
     * @throws IntegrationException
     */
    public function syncFromRouter(Router $router): array
    {
        $connection = $this->connection($router);
        $profiles = $this->driver->listProfiles($connection);
        $pools = $this->driver->listIpPools($connection);

        $counts = DB::transaction(function () use ($router, $profiles, $pools): array {
            $seen = array_map(fn (PppProfile $profile): int => $this->upsertProfile($router, $profile), $profiles);

            $deactivated = RouterProfile::query()
                ->where('router_id', $router->id)
                ->whereNotIn('id', $seen === [] ? [0] : $seen)
                ->where('is_active', true)
                ->update(['is_active' => false, 'updated_at' => now()]);

            IpPool::query()->where('router_id', $router->id)->delete();
            foreach ($pools as $pool) {
                $this->insertPool($router, $pool);
            }

            return ['profiles' => count($seen), 'deactivated' => $deactivated, 'pools' => count($pools)];
        });

        $this->radius->syncTenants($router->tenant_id);

        return $counts;
    }

    public function connection(Router $router): RouterConnection
    {
        return new RouterConnection($router->ip_address, $router->api_port, $router->api_user, $router->api_password);
    }

    private function upsertProfile(Router $router, PppProfile $profile): int
    {
        $existing = RouterProfile::query()->where('router_id', $router->id)->where('mikrotik_id', $profile->mikrotikId)->first()
            ?? RouterProfile::query()->where('router_id', $router->id)->whereNull('mikrotik_id')->where('name', $profile->name)->first();

        $values = [
            'tenant_id' => $router->tenant_id,
            'router_id' => $router->id,
            'mikrotik_id' => $profile->mikrotikId,
            'name' => $profile->name,
            'type' => 'pppoe',
            'local_address' => $profile->localAddress,
            'remote_address' => $profile->remoteAddress,
            'rate_limit' => $profile->rateLimit,
            'is_active' => true,
            'raw_data' => (array) $profile,
        ];

        if ($existing === null) {
            return RouterProfile::query()->create($values)->id;
        }

        $existing->update($values);

        return $existing->id;
    }

    private function insertPool(Router $router, DriverIpPool $pool): void
    {
        IpPool::query()->create([
            'tenant_id' => $router->tenant_id,
            'router_id' => $router->id,
            'mikrotik_id' => $pool->mikrotikId,
            'name' => $pool->name,
            'ranges' => $pool->ranges,
            'next_pool' => $pool->nextPool,
        ]);
    }
}
