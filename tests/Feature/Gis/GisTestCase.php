<?php

namespace Tests\Feature\Gis;

use App\Modules\Customer\Models\Customer;
use App\Modules\Gis\Models\CustomerMap;
use App\Modules\Gis\Models\Odc;
use App\Modules\Gis\Models\Odp;
use Tests\Feature\Customer\CustomerScreenTestCase;

/**
 * Assets around a point in Bandung. Distances are checked against the
 * haversine formula on the mean Earth radius (IUGG, 6 371 008.8 m):
 * PostGIS measures on the WGS 84 ellipsoid. Near the equator a north-south
 * distance on the ellipsoid is about 0.54% shorter than on the sphere, so
 * the tolerance is 0.5% or 2 m, whichever is larger (under 1 m apart for
 * these fixtures, docs/performa.md).
 */
abstract class GisTestCase extends CustomerScreenTestCase
{
    protected const LAT = -6.9147;

    protected const LNG = 107.6098;

    protected Odc $odc;

    private int $customerSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->odc = $this->odc('ODC-BDG-01', -6.9100, 107.6050);
    }

    protected function odc(string $code, float $lat, float $lng, int $ports = 144): Odc
    {
        return Odc::factory()->create(['tenant_id' => $this->tenant->id, 'code' => $code, 'name' => "ODC {$code}", 'total_ports' => $ports, 'location' => self::point($lat, $lng)]);
    }

    protected function odp(string $code, float $lat, float $lng, int $ports = 16, ?Odc $odc = null): Odp
    {
        return Odp::factory()->create([
            'tenant_id' => $this->tenant->id, 'odc_id' => ($odc ?? $this->odc)->id, 'code' => $code, 'name' => "ODP {$code}",
            'total_ports' => $ports, 'location' => self::point($lat, $lng),
        ]);
    }

    /**
     * A customer of branch A connected to the ODP.
     */
    protected function connect(?Odp $odp, string $status = 'active', ?float $lat = null, ?float $lng = null, array $attributes = []): Customer
    {
        $this->customerSequence++;
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id, 'status' => $status,
            'code' => sprintf('CUST-%05d', 90000 + $this->customerSequence), 'phone' => sprintf('0813%08d', $this->customerSequence), ...$attributes,
        ]);
        CustomerMap::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'odp_id' => $odp?->id,
            'location' => self::point($lat ?? self::LAT, $lng ?? self::LNG),
        ]);

        return $customer;
    }

    protected static function point(float $lat, float $lng): string
    {
        return sprintf('SRID=4326;POINT(%.7F %.7F)', $lng, $lat);
    }

    /**
     * Great-circle distance in metres (haversine).
     */
    protected static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $radius = 6371008.8;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $radius * asin(sqrt($a));
    }

    /**
     * Within 0.5% or 2 m of the expected distance, whichever is larger.
     */
    protected function assertDistance(float $expected, float $actual, string $message = ''): void
    {
        $this->assertEqualsWithDelta($expected, $actual, max(2.0, $expected * 0.005), $message);
    }
}
