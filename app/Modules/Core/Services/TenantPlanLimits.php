<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Tenant;
use App\Shared\Tenancy\Exceptions\MissingTenantContextException;
use App\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Enforces max_customers and max_routers of the active tenant (decision K2,
 * S2.5). The Customer and Network modules create their rows through
 * createWithinLimit(); Core cannot count rows of other modules itself.
 *
 * The tenant row is locked for the count and the insert, so two requests
 * at the same time cannot both take the last free slot.
 */
class TenantPlanLimits
{
    public function __construct(private TenantContext $tenantContext) {}

    /**
     * @template TReturn
     *
     * @param  Closure(): int  $countInUse  counts the rows that use the limit now
     * @param  Closure(): TReturn  $create  creates the new rows
     * @return TReturn
     *
     * @throws PlanLimitExceededException
     */
    public function createWithinLimit(PlanResource $resource, Closure $countInUse, Closure $create, int $adding = 1): mixed
    {
        return DB::transaction(function () use ($resource, $countInUse, $create, $adding): mixed {
            $tenant = $this->activeTenant(lock: true);
            $limit = $resource->limitOf($tenant);

            if ($countInUse() + $adding > $limit) {
                throw PlanLimitExceededException::for($resource, $limit);
            }

            return $create();
        });
    }

    public function limit(PlanResource $resource): int
    {
        return $resource->limitOf($this->activeTenant(lock: false));
    }

    private function activeTenant(bool $lock): Tenant
    {
        $tenantId = $this->tenantContext->id() ?? throw new MissingTenantContextException('Batas plan membutuhkan tenant aktif.');

        return Tenant::query()->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($tenantId);
    }
}
