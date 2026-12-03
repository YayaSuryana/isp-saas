<?php

namespace App\Modules\Gis\Services;

/**
 * Asset types imported from CSV (decision GIS-F).
 */
enum AssetKind: string
{
    case Odc = 'odc';
    case Odp = 'odp';

    public function label(): string
    {
        return match ($this) {
            self::Odc => 'ODC',
            self::Odp => 'ODP',
        };
    }

    /**
     * CSV columns, in the order of the sample file.
     *
     * @return list<string>
     */
    public function columns(): array
    {
        return match ($this) {
            self::Odc => ['code', 'name', 'total_ports', 'latitude', 'longitude'],
            self::Odp => ['code', 'name', 'odc_code', 'total_ports', 'latitude', 'longitude'],
        };
    }

    /**
     * Sample rows for the template download.
     *
     * @return list<list<string>>
     */
    public function sample(): array
    {
        return match ($this) {
            self::Odc => [['ODC-BDG-01', 'ODC Antapani', '144', '-6.9147', '107.6608']],
            self::Odp => [['ODP-BDG-001', 'ODP Antapani 1', 'ODC-BDG-01', '16', '-6.9152', '107.6621']],
        };
    }
}
