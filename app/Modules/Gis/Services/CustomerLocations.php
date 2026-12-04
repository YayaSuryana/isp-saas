<?php

namespace App\Modules\Gis\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Gis\Models\CustomerMap;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Location and ODP of a customer (customer_maps, one row per customer,
 * decision GIS-E), set from the customer form.
 */
class CustomerLocations
{
    public function __construct(
        private OdpSearch $search,
        private AuditTrail $audit,
        private TenantContext $tenantContext,
    ) {}

    /**
     * @return array{latitude: float, longitude: float, odpId: ?int, odpCode: ?string, distance: ?float}|null
     */
    public function of(int $customerId): ?array
    {
        $row = DB::table('customer_maps')
            ->leftJoin('odps', 'odps.id', '=', 'customer_maps.odp_id')
            ->where('customer_maps.tenant_id', $this->tenantContext->id())
            ->where('customer_maps.customer_id', $customerId)
            ->selectRaw('ST_Y(customer_maps.location::geometry) as lat, ST_X(customer_maps.location::geometry) as lng, customer_maps.odp_id, odps.code as odp_code')
            ->selectRaw('ST_Distance(customer_maps.location, odps.location) as distance')
            ->first();

        return $row === null ? null : [
            'latitude' => (float) $row->lat,
            'longitude' => (float) $row->lng,
            'odpId' => $row->odp_id === null ? null : (int) $row->odp_id,
            'odpCode' => $row->odp_code,
            'distance' => $row->distance === null ? null : (float) $row->distance,
        ];
    }

    /**
     * Places the customer and, when an ODP is given, takes one of its ports.
     * Keeping the ODP the customer already has is always allowed; a new one
     * must be within the radius and have a free port, checked again under a
     * lock on that ODP so two customers cannot take its last port.
     *
     * @throws OdpUnavailableException
     */
    public function assign(int $customerId, float $latitude, float $longitude, ?int $odpId): void
    {
        DB::transaction(function () use ($customerId, $latitude, $longitude, $odpId): void {
            $map = CustomerMap::query()->where('customer_id', $customerId)->first();
            $keepsOdp = $map !== null && $odpId !== null && $map->odp_id === $odpId;

            if ($odpId !== null && ! $keepsOdp) {
                DB::select('select pg_advisory_xact_lock(hashtext(?))', ["gis:odp:{$odpId}"]);

                if (! $this->search->isAvailable($odpId, $latitude, $longitude, $customerId)) {
                    throw new OdpUnavailableException('ODP ini sudah penuh atau di luar jangkauan. Pilih ODP lain dari daftar.');
                }
            }

            $location = sprintf('SRID=4326;POINT(%.7F %.7F)', $longitude, $latitude);

            if ($map === null) {
                $map = CustomerMap::query()->create(['customer_id' => $customerId, 'odp_id' => $odpId, 'location' => $location]);
                $this->audit->created($map);

                return;
            }

            $current = $this->of($customerId);
            $moved = $current === null || round($current['latitude'], 7) !== round($latitude, 7) || round($current['longitude'], 7) !== round($longitude, 7);
            $this->audit->saveChanges($map, ['odp_id' => $odpId, ...($moved ? ['location' => $location] : [])]);
        });
    }

    /**
     * ODP of each customer among the ids that has one (field taskboard).
     *
     * @param  list<int>  $customerIds
     * @return array<int, array{code: string, name: ?string}> customer id => ODP
     */
    public function odpsOf(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return DB::table('customer_maps')
            ->join('odps', 'odps.id', '=', 'customer_maps.odp_id')
            ->where('customer_maps.tenant_id', $this->tenantContext->id())
            ->whereIn('customer_maps.customer_id', array_values(array_unique($customerIds)))
            ->get(['customer_maps.customer_id', 'odps.code', 'odps.name'])
            ->mapWithKeys(fn (object $row): array => [(int) $row->customer_id => ['code' => $row->code, 'name' => $row->name]])
            ->all();
    }

    /**
     * Straight-line distances in metres (WGS 84 ellipsoid, decision GIS-C)
     * from a point, e.g. the technician's phone (S4.7), to the customer and
     * to an ODP. The point is not stored. Null when the customer has no
     * location.
     *
     * @return array{customer: float, odp: ?float}|null
     */
    public function distancesFrom(int $customerId, float $latitude, float $longitude, ?int $odpId): ?array
    {
        $row = DB::table('customer_maps')
            ->leftJoin('odps', fn ($join) => $join->where('odps.id', $odpId)->where('odps.tenant_id', $this->tenantContext->id()))
            ->where('customer_maps.tenant_id', $this->tenantContext->id())
            ->where('customer_maps.customer_id', $customerId)
            ->selectRaw('ST_Distance(customer_maps.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) as to_customer', [$longitude, $latitude])
            ->selectRaw('ST_Distance(odps.location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) as to_odp', [$longitude, $latitude])
            ->first();

        return $row === null ? null : [
            'customer' => round((float) $row->to_customer, 1),
            'odp' => $row->to_odp === null ? null : round((float) $row->to_odp, 1),
        ];
    }

    /**
     * The ODP to show a technician: the customer's own, or else the nearest
     * one with a free port around the customer (decision GIS-C radius).
     *
     * @return array{id: int, code: string, name: ?string, distance: ?float, own: bool, latitude: float, longitude: float}|null
     */
    public function fieldOdp(int $customerId): ?array
    {
        $location = $this->of($customerId);

        if ($location === null) {
            return null;
        }

        if ($location['odpId'] !== null) {
            $odp = DB::table('odps')->where('tenant_id', $this->tenantContext->id())->where('id', $location['odpId'])
                ->selectRaw('name, ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng')->first();

            return $odp === null ? null : [
                'id' => $location['odpId'], 'code' => (string) $location['odpCode'], 'name' => $odp->name,
                'distance' => $location['distance'], 'own' => true, 'latitude' => (float) $odp->lat, 'longitude' => (float) $odp->lng,
            ];
        }

        $nearest = $this->search->nearest($location['latitude'], $location['longitude'], limit: 1)[0] ?? null;

        return $nearest === null ? null : [
            'id' => $nearest->id, 'code' => $nearest->code, 'name' => $nearest->name,
            'distance' => $nearest->distance, 'own' => false, 'latitude' => $nearest->latitude, 'longitude' => $nearest->longitude,
        ];
    }

    public function clear(int $customerId): void
    {
        $map = CustomerMap::query()->where('customer_id', $customerId)->first();

        if ($map !== null) {
            $map->delete();
            $this->audit->deleted($map);
        }
    }
}
