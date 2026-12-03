<?php

namespace App\Modules\Gis\Services;

use App\Modules\Core\Services\TenantSettings;
use Illuminate\Support\Facades\Log;

/**
 * GIS rules of one tenant, from settings group "gis" (Settings →
 * Parameter). A missing value uses the default; an invalid one uses the
 * default too and is logged.
 *
 * | key | default | range | meaning |
 * |---|---|---|---|
 * | search_radius_m | 500 | 50–5000 | how far (metres) to look for an ODP with a free port (GIS-C) |
 */
final readonly class GisSettings
{
    public const GROUP = 'gis';

    public function __construct(public int $searchRadius) {}

    public static function forTenant(int $tenantId): self
    {
        $value = trim(app(TenantSettings::class)->get($tenantId, self::GROUP, 'search_radius_m', '500'));

        if (preg_match('/^\d+$/', $value) === 1 && (int) $value >= 50 && (int) $value <= 5000) {
            return new self((int) $value);
        }

        Log::warning('Pengaturan gis tidak valid; memakai nilai bawaan.', ['tenant_id' => $tenantId, 'key' => 'gis.search_radius_m', 'value' => $value, 'default' => 500]);

        return new self(500);
    }
}
