<?php

namespace App\Modules\Gis\Services;

/**
 * One ODP found near a point: distance along the WGS 84 ellipsoid, in
 * metres.
 */
final readonly class NearestOdp
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public string $odcCode,
        public float $distance,
        public int $totalPorts,
        public int $freePorts,
        public float $latitude,
        public float $longitude,
    ) {}

    /**
     * @return array{id: int, code: string, name: string, odc: string, distance: float, totalPorts: int, freePorts: int, lat: float, lng: float}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'code' => $this->code, 'name' => $this->name, 'odc' => $this->odcCode,
            'distance' => round($this->distance, 1), 'totalPorts' => $this->totalPorts, 'freePorts' => $this->freePorts,
            'lat' => $this->latitude, 'lng' => $this->longitude,
        ];
    }
}
