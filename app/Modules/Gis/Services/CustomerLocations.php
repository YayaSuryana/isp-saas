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

    public function clear(int $customerId): void
    {
        $map = CustomerMap::query()->where('customer_id', $customerId)->first();

        if ($map !== null) {
            $map->delete();
            $this->audit->deleted($map);
        }
    }
}
