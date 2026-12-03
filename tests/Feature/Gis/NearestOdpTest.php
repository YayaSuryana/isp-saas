<?php

namespace Tests\Feature\Gis;

use App\Modules\Core\Models\Setting;
use App\Modules\Gis\Models\Odc;
use App\Modules\Gis\Models\Odp;
use App\Modules\Gis\Services\NearestOdp;
use App\Modules\Gis\Services\OdpSearch;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Nearest ODP with a free port (KAK Modul 8, decisions GIS-B to GIS-D).
 * Three fixture ODP around the point (-6.9147, 107.6098):
 *
 * | ODP | position | haversine | ports |
 * |---|---|---|---|
 * | ODP-C | 0.0005° N, 0.0002° E | ≈ 59.8 m | 2 of 2 used: full |
 * | ODP-A | 0.0010° N | ≈ 111.2 m | 16, 1 used |
 * | ODP-B | 0.0032° E | ≈ 353.2 m | 8, free |
 */
class NearestOdpTest extends GisTestCase
{
    private const ODP_A = [-6.9137, 107.6098];

    private const ODP_B = [-6.9147, 107.6130];

    private const ODP_C = [-6.9142, 107.6100];

    protected function setUp(): void
    {
        parent::setUp();

        $a = $this->odp('ODP-A', ...self::ODP_A);
        $this->odp('ODP-B', ...self::ODP_B, ports: 8);
        $c = $this->odp('ODP-C', ...self::ODP_C, ports: 2);
        $this->connect($a);
        $this->connect($c);
        $this->connect($c, 'isolated');
    }

    /**
     * @return list<NearestOdp>
     */
    private function nearest(?int $radius = null): array
    {
        return app(TenantContext::class)->run($this->tenant->id, fn () => app(OdpSearch::class)->nearest(self::LAT, self::LNG, $radius));
    }

    public function test_the_nearest_odp_with_a_free_port_comes_first_with_its_distance_in_metres(): void
    {
        $results = $this->nearest();

        $this->assertSame(['ODP-A', 'ODP-B'], array_map(fn (NearestOdp $odp): string => $odp->code, $results), 'ODP-C penuh dilewati walau paling dekat.');

        $expectedA = self::haversine(self::LAT, self::LNG, ...self::ODP_A);
        $expectedB = self::haversine(self::LAT, self::LNG, ...self::ODP_B);
        $this->assertEqualsWithDelta(111.2, $expectedA, 0.1, 'Hitungan manual: 0,001° × π/180 × 6.371.008,8 m.');
        $this->assertEqualsWithDelta(353.2, $expectedB, 0.1, 'Hitungan manual: 0,0032° × π/180 × 6.371.008,8 m × cos 6,9147°.');
        $this->assertDistance($expectedA, $results[0]->distance, 'ODP-A');
        $this->assertDistance($expectedB, $results[1]->distance, 'ODP-B');

        $this->assertSame([16, 15, 'ODC-BDG-01'], [$results[0]->totalPorts, $results[0]->freePorts, $results[0]->odcCode]);
        $this->assertSame([8, 8], [$results[1]->totalPorts, $results[1]->freePorts]);
        $this->assertEqualsWithDelta(self::ODP_A[0], $results[0]->latitude, 1e-7);
    }

    public function test_an_odp_beyond_the_radius_is_left_out(): void
    {
        $this->assertSame(['ODP-A'], array_map(fn (NearestOdp $odp): string => $odp->code, $this->nearest(200)));

        Setting::factory()->create(['tenant_id' => $this->tenant->id, 'group' => 'gis', 'key' => 'search_radius_m', 'value' => '100']);
        $this->assertSame([], $this->nearest(), 'Radius tenant 100 m: ODP-A (111 m) di luar.');
    }

    public function test_a_terminated_or_deleted_customer_frees_the_port(): void
    {
        $holders = DB::table('customer_maps')->join('odps', 'odps.id', '=', 'customer_maps.odp_id')->where('odps.code', 'ODP-C')->pluck('customer_id');
        DB::table('customers')->where('id', $holders[0])->update(['status' => 'terminated']);

        $this->assertSame(['ODP-C', 'ODP-A', 'ODP-B'], array_map(fn (NearestOdp $odp): string => $odp->code, $this->nearest()));
        $this->assertSame(1, $this->nearest()[0]->freePorts);
        $this->assertDistance(self::haversine(self::LAT, self::LNG, ...self::ODP_C), $this->nearest()[0]->distance);

        DB::table('customers')->where('id', $holders[0])->update(['status' => 'active', 'deleted_at' => now()]);
        $this->assertSame('ODP-C', $this->nearest()[0]->code, 'Pelanggan terhapus juga melepas port.');
    }

    public function test_assets_of_another_tenant_are_never_found(): void
    {
        $other = $this->makeTenant();
        $otherOdc = Odc::factory()->create(['tenant_id' => $other->id]);
        Odp::factory()->create(['tenant_id' => $other->id, 'odc_id' => $otherOdc->id, 'code' => 'ODP-LAIN', 'location' => self::point(self::LAT, self::LNG)]);

        $this->assertNotContains('ODP-LAIN', array_map(fn (NearestOdp $odp): string => $odp->code, $this->nearest()));
    }

    public function test_the_query_uses_the_gist_index_on_odps_location(): void
    {
        DB::statement(<<<'SQL'
            insert into odps (tenant_id, odc_id, code, name, total_ports, location, created_at, updated_at)
            select ?, ?, 'ODP-SIM-' || n, 'Simulasi ' || n, 16,
                ST_SetSRID(ST_MakePoint(107.40 + (n % 100) * 0.005, -7.10 + (n / 100) * 0.004), 4326)::geography, now(), now()
            from generate_series(1, 10000) as n
            SQL, [$this->tenant->id, $this->odc->id]);
        DB::statement('analyze odps');
        DB::statement('analyze customer_maps');

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query;
        });
        $this->assertSame('ODP-A', $this->nearest()[0]->code);
        $search = collect($queries)->first(fn ($query): bool => str_contains($query->sql, 'ST_DWithin'));

        $plan = collect(DB::select('explain '.$search->sql, $search->bindings))->pluck('QUERY PLAN')->implode("\n");

        fwrite(STDERR, "\nEXPLAIN pencarian ODP terdekat (10.003 ODP):\n{$plan}\n");
        $this->assertMatchesRegularExpression('/Index Scan (using|on) odps_location_spatialindex/', $plan);
        $this->assertStringContainsString('Index Cond: (location && _st_expand(', $plan, 'Kotak radius dicari lewat indeks GIST.');
        $this->assertStringContainsString('st_dwithin(location', $plan, 'Jarak tepat diperiksa ulang pada baris hasil indeks.');
        $this->assertStringNotContainsString('Seq Scan on odps', $plan);
    }
}
