<?php

namespace App\Modules\Gis\Services;

use App\Modules\Customer\Services\CustomerDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Nearest ODP with a free port (KAK Modul 8, decisions GIS-B to GIS-D).
 *
 * ST_DWithin on the geography column keeps the search inside the radius
 * and lets PostgreSQL use the GIST index on odps.location; the rows left
 * are ordered by ST_Distance (metres on the WGS 84 ellipsoid). Ports in use
 * are the customer_maps rows of customers that are not terminated or
 * deleted; a full ODP is left out by the query itself.
 */
class OdpSearch
{
    public const MAX_RESULTS = 5;

    public function __construct(
        private TenantContext $tenantContext,
        private CustomerDirectory $customers,
    ) {}

    /**
     * @param  int|null  $radius  metres; the tenant setting gis.search_radius_m when null
     * @param  int|null  $exceptCustomerId  a customer whose own port does not count (changing their location)
     * @param  int|null  $keepOdpId  the customer's current ODP: listed first even when out of the radius
     * @return list<NearestOdp>
     */
    public function nearest(float $latitude, float $longitude, ?int $radius = null, int $limit = self::MAX_RESULTS, ?int $exceptCustomerId = null, ?int $keepOdpId = null): array
    {
        $radius ??= $this->radius();
        $available = fn (Builder $query) => $query
            ->whereRaw('ST_DWithin(odps.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)', [$longitude, $latitude, $radius])
            ->whereRaw('odps.total_ports - coalesce(used.ports, 0) > 0');

        return $this->query($latitude, $longitude, $exceptCustomerId)
            ->when(
                $keepOdpId === null,
                $available,
                fn (Builder $query) => $query->where(fn (Builder $inner) => $available($inner)->orWhere('odps.id', $keepOdpId))->orderByRaw('odps.id = ? desc', [$keepOdpId]),
            )
            ->orderBy('distance')
            ->orderBy('odps.code')
            ->limit($limit)
            ->get()
            ->map(fn (object $row): NearestOdp => new NearestOdp(
                (int) $row->id, $row->code, $row->name, $row->odc_code, (float) $row->distance,
                (int) $row->total_ports, (int) $row->total_ports - (int) $row->used_ports, (float) $row->lat, (float) $row->lng,
            ))
            ->all();
    }

    /**
     * Whether the ODP is one the point may be connected to: within the
     * radius and with a free port.
     */
    public function isAvailable(int $odpId, float $latitude, float $longitude, ?int $exceptCustomerId = null): bool
    {
        return $this->query($latitude, $longitude, $exceptCustomerId)
            ->where('odps.id', $odpId)
            ->whereRaw('ST_DWithin(odps.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)', [$longitude, $latitude, $this->radius()])
            ->whereRaw('odps.total_ports - coalesce(used.ports, 0) > 0')
            ->exists();
    }

    public function radius(): int
    {
        return GisSettings::forTenant((int) $this->tenantContext->id())->searchRadius;
    }

    /**
     * Ports in use per ODP of the active tenant.
     */
    public function usedPorts(?int $exceptCustomerId = null): Builder
    {
        return DB::table('customer_maps')
            ->selectRaw('odp_id, count(*) as ports')
            ->where('tenant_id', $this->tenantContext->id())
            ->whereNotNull('odp_id')
            ->whereIn('customer_id', $this->customers->portHolders())
            ->when($exceptCustomerId !== null, fn (Builder $query) => $query->where('customer_id', '!=', $exceptCustomerId))
            ->groupBy('odp_id');
    }

    private function query(float $latitude, float $longitude, ?int $exceptCustomerId): Builder
    {
        return DB::table('odps')
            ->join('odcs', 'odcs.id', '=', 'odps.odc_id')
            ->leftJoinSub($this->usedPorts($exceptCustomerId), 'used', 'used.odp_id', '=', 'odps.id')
            ->where('odps.tenant_id', $this->tenantContext->id())
            ->select(['odps.id', 'odps.code', 'odps.name', 'odps.total_ports', 'odcs.code as odc_code'])
            ->selectRaw('coalesce(used.ports, 0) as used_ports')
            ->selectRaw('ST_Distance(odps.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) as distance', [$longitude, $latitude])
            ->selectRaw('ST_Y(odps.location::geometry) as lat, ST_X(odps.location::geometry) as lng');
    }
}
