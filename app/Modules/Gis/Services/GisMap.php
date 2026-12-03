<?php

namespace App\Modules\Gis\Services;

use App\Modules\Customer\Services\CustomerDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Markers of the map screen. ODC and ODP are tenant wide; customers follow
 * the user's branch scope. Markers are read per visible area (bounding box,
 * through the GIST indexes) and capped per kind.
 */
class GisMap
{
    public const LIMIT = 2000;

    public function __construct(
        private TenantContext $tenantContext,
        private CustomerDirectory $customers,
        private OdpSearch $search,
    ) {}

    /**
     * @param  array{0: float, 1: float, 2: float, 3: float}  $bbox  west, south, east, north
     * @return array{odcs: list<array<string, mixed>>, odps: list<array<string, mixed>>, customers: list<array<string, mixed>>, truncated: bool}
     */
    public function features(array $bbox): array
    {
        $odcs = $this->inBox('odcs', $bbox)
            ->addSelect(['odcs.id', 'odcs.code', 'odcs.name', 'odcs.total_ports'])
            ->selectRaw('(select count(*) from odps where odps.odc_id = odcs.id) as odp_count')
            ->orderBy('odcs.id')
            ->limit(self::LIMIT + 1)
            ->get();

        $odps = $this->inBox('odps', $bbox)
            ->join('odcs', 'odcs.id', '=', 'odps.odc_id')
            ->leftJoinSub($this->search->usedPorts(), 'used', 'used.odp_id', '=', 'odps.id')
            ->addSelect(['odps.id', 'odps.code', 'odps.name', 'odps.total_ports', 'odcs.code as odc_code'])
            ->selectRaw('coalesce(used.ports, 0) as used_ports')
            ->orderBy('odps.id')
            ->limit(self::LIMIT + 1)
            ->get();

        $visible = $this->customers->visibleIds();
        $maps = $this->inBox('customer_maps', $bbox)
            ->leftJoin('odps', 'odps.id', '=', 'customer_maps.odp_id')
            ->when($visible !== null, fn (Builder $query) => $query->whereIn('customer_maps.customer_id', $visible))
            ->addSelect(['customer_maps.customer_id', 'odps.code as odp_code'])
            ->orderBy('customer_maps.id')
            ->limit(self::LIMIT + 1)
            ->get();
        $summaries = $this->customers->summaries($maps->pluck('customer_id')->map(fn ($id): int => (int) $id)->all());

        return [
            'odcs' => $odcs->take(self::LIMIT)->map(fn (object $row): array => [
                'id' => (int) $row->id, 'code' => $row->code, 'name' => $row->name,
                'totalPorts' => (int) $row->total_ports, 'odpCount' => (int) $row->odp_count, 'lat' => (float) $row->lat, 'lng' => (float) $row->lng,
            ])->values()->all(),
            'odps' => $odps->take(self::LIMIT)->map(fn (object $row): array => [
                'id' => (int) $row->id, 'code' => $row->code, 'name' => $row->name, 'odc' => $row->odc_code,
                'totalPorts' => (int) $row->total_ports, 'freePorts' => (int) $row->total_ports - (int) $row->used_ports, 'lat' => (float) $row->lat, 'lng' => (float) $row->lng,
            ])->values()->all(),
            'customers' => $maps->take(self::LIMIT)->filter(fn (object $row): bool => isset($summaries[(int) $row->customer_id]))->map(fn (object $row): array => [
                'id' => (int) $row->customer_id, 'name' => $summaries[(int) $row->customer_id]['name'], 'code' => $summaries[(int) $row->customer_id]['code'],
                'status' => $summaries[(int) $row->customer_id]['status'], 'odp' => $row->odp_code, 'lat' => (float) $row->lat, 'lng' => (float) $row->lng,
            ])->values()->all(),
            'truncated' => $odcs->count() > self::LIMIT || $odps->count() > self::LIMIT || $maps->count() > self::LIMIT,
        ];
    }

    /**
     * South-west and north-east corners around every asset and mapped
     * customer of the tenant, or null when there is none.
     *
     * @return array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}|null
     */
    public function extent(): ?array
    {
        $tenantId = $this->tenantContext->id();
        $row = DB::selectOne(<<<'SQL'
            select ST_YMin(e) as south, ST_XMin(e) as west, ST_YMax(e) as north, ST_XMax(e) as east from (
                select ST_Extent(location::geometry) as e from (
                    select location from odcs where tenant_id = ?
                    union all select location from odps where tenant_id = ?
                    union all select location from customer_maps where tenant_id = ?
                ) points
            ) box
            SQL, [$tenantId, $tenantId, $tenantId]);

        return $row->south === null ? null : [[(float) $row->south, (float) $row->west], [(float) $row->north, (float) $row->east]];
    }

    /**
     * @return array{odcs: int, odps: int, fullOdps: int, freePorts: int}
     */
    public function stats(): array
    {
        $row = DB::table('odps')
            ->leftJoinSub($this->search->usedPorts(), 'used', 'used.odp_id', '=', 'odps.id')
            ->where('odps.tenant_id', $this->tenantContext->id())
            ->selectRaw('count(*) as odps, count(*) filter (where odps.total_ports - coalesce(used.ports, 0) <= 0) as full_odps')
            ->selectRaw('coalesce(sum(greatest(odps.total_ports - coalesce(used.ports, 0), 0)), 0) as free_ports')
            ->first();

        return [
            'odcs' => DB::table('odcs')->where('tenant_id', $this->tenantContext->id())->count(),
            'odps' => (int) $row->odps,
            'fullOdps' => (int) $row->full_odps,
            'freePorts' => (int) $row->free_ports,
        ];
    }

    /**
     * @param  array{0: float, 1: float, 2: float, 3: float}  $bbox
     */
    private function inBox(string $table, array $bbox): Builder
    {
        return DB::table($table)
            ->where("{$table}.tenant_id", $this->tenantContext->id())
            ->whereRaw("{$table}.location && ST_MakeEnvelope(?, ?, ?, ?, 4326)::geography", $bbox)
            ->selectRaw("ST_Y({$table}.location::geometry) as lat, ST_X({$table}.location::geometry) as lng");
    }
}
