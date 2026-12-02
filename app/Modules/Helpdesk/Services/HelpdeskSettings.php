<?php

namespace App\Modules\Helpdesk\Services;

use App\Modules\Core\Services\TenantSettings;
use Illuminate\Support\Facades\Log;

/**
 * Helpdesk rules of one tenant, from settings group "helpdesk" (Settings →
 * Parameter). A missing or invalid value uses the default; an invalid one
 * is logged.
 *
 * | key | default | range | meaning |
 * |---|---|---|---|
 * | broadcast_batch_size | 50 | 1–500 | messages per batch (NTF-B) |
 * | broadcast_batch_delay | 60 | 10–3600 | seconds between batches |
 * | broadcast_jitter | 15 | 0–600 | up to this many extra random seconds per gap |
 * | broadcast_max_attempts | 3 | 1–10 | tries per recipient when the provider cannot be reached |
 * | sla_hours_critical | 4 | 1–720 | hours to resolve a Critical ticket (TKT-B) |
 * | sla_hours_high | 8 | 1–720 | High |
 * | sla_hours_normal | 24 | 1–720 | Normal |
 */
final readonly class HelpdeskSettings
{
    public const GROUP = 'helpdesk';

    /**
     * @param  array{critical: int, high: int, normal: int}  $slaHours
     */
    public function __construct(
        public int $batchSize,
        public int $batchDelay,
        public int $jitter,
        public int $maxAttempts,
        public array $slaHours,
    ) {}

    public static function forTenant(int $tenantId): self
    {
        $settings = app(TenantSettings::class);
        $read = function (string $key, int $default, int $min, int $max) use ($settings, $tenantId): int {
            $value = trim($settings->get($tenantId, self::GROUP, $key, (string) $default));

            if (preg_match('/^\d+$/', $value) === 1 && (int) $value >= $min && (int) $value <= $max) {
                return (int) $value;
            }

            Log::warning('Pengaturan helpdesk tidak valid; memakai nilai bawaan.', ['tenant_id' => $tenantId, 'key' => self::GROUP.'.'.$key, 'value' => $value, 'default' => $default]);

            return $default;
        };

        return new self(
            $read('broadcast_batch_size', 50, 1, 500),
            $read('broadcast_batch_delay', 60, 10, 3600),
            $read('broadcast_jitter', 15, 0, 600),
            $read('broadcast_max_attempts', 3, 1, 10),
            [
                'critical' => $read('sla_hours_critical', 4, 1, 720),
                'high' => $read('sla_hours_high', 8, 1, 720),
                'normal' => $read('sla_hours_normal', 24, 1, 720),
            ],
        );
    }
}
