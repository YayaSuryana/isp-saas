<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Support\Rupiah;
use App\Modules\Core\Services\TenantSettings;
use DateTimeZone;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Billing rules of one tenant, from settings group "billing" (Settings →
 * Parameter). A missing value uses the default; an invalid one uses the
 * default too and is logged, so one typo does not stop billing.
 *
 * | key | default | meaning |
 * |---|---|---|
 * | timezone | Asia/Jakarta | dates of periods, due dates, and lateness |
 * | due_day | 10 | due day of the month for a full-month invoice |
 * | first_invoice_due_days | 7 | at least this many days after issue |
 * | penalty_type | fixed | fixed, per_day, percent |
 * | penalty_amount | 0 | whole rupiah, digits only (fixed, per_day), or percent 0–100 with up to 2 decimals; 0 = no penalty |
 * | penalty_max | 0 | cap in whole rupiah, digits only; 0 = no cap |
 * | penalty_grace_days | 3 | days after the due date without penalty |
 * | isolation_grace_days | 3 | days after the due date before auto-isolation (ISO-B) |
 * | isolation_time | 01:00 | local time (HH:MM) of the daily isolation run (ISO-C) |
 * | reminder_days_before | 3 | remind unpaid invoices due within this many days (NTF-F) |
 * | reminder_time | 09:00 | local time (HH:MM) of the daily reminder run |
 */
final readonly class BillingSettings
{
    public const GROUP = 'billing';

    public function __construct(
        public DateTimeZone $timezone,
        public int $dueDay,
        public int $firstInvoiceDueDays,
        public PenaltyType $penaltyType,
        public string $penaltyAmount,
        public string $penaltyMax,
        public int $penaltyGraceDays,
        public int $isolationGraceDays = 3,
        public string $isolationTime = '01:00',
        public int $reminderDaysBefore = 3,
        public string $reminderTime = '09:00',
    ) {}

    public static function forTenant(int $tenantId): self
    {
        $settings = app(TenantSettings::class);
        $read = fn (string $key, string $default): string => $settings->get($tenantId, self::GROUP, $key, $default);
        $valid = function (string $key, string $default, callable $parse) use ($read, $tenantId): mixed {
            $value = $read($key, $default);
            try {
                return $parse($value);
            } catch (InvalidArgumentException|\Exception) {
                Log::warning('Pengaturan tagihan tidak valid; memakai nilai bawaan.', ['tenant_id' => $tenantId, 'key' => self::GROUP.'.'.$key, 'value' => $value, 'default' => $default]);

                return $parse($default);
            }
        };

        $penaltyType = $valid('penalty_type', PenaltyType::Fixed->value, fn (string $value): PenaltyType => PenaltyType::tryFrom($value) ?? throw new InvalidArgumentException($value));

        return new self(
            $valid('timezone', 'Asia/Jakarta', fn (string $value): DateTimeZone => new DateTimeZone($value)),
            $valid('due_day', '10', fn (string $value): int => self::integer($value, 1, 28)),
            $valid('first_invoice_due_days', '7', fn (string $value): int => self::integer($value, 0, 60)),
            $penaltyType,
            $valid('penalty_amount', '0', fn (string $value): string => $penaltyType === PenaltyType::Percent ? self::percent($value) : self::wholeRupiah($value)),
            $valid('penalty_max', '0', fn (string $value): string => self::wholeRupiah($value)),
            $valid('penalty_grace_days', '3', fn (string $value): int => self::integer($value, 0, 60)),
            $valid('isolation_grace_days', '3', fn (string $value): int => self::integer($value, 0, 60)),
            $valid('isolation_time', '01:00', fn (string $value): string => self::time($value)),
            $valid('reminder_days_before', '3', fn (string $value): int => self::integer($value, 0, 30)),
            $valid('reminder_time', '09:00', fn (string $value): string => self::time($value)),
        );
    }

    private static function integer(string $value, int $min, int $max): int
    {
        if (preg_match('/^\d+$/', trim($value)) !== 1 || (int) $value < $min || (int) $value > $max) {
            throw new InvalidArgumentException($value);
        }

        return (int) $value;
    }

    /**
     * 24-hour HH:MM, e.g. "01:00".
     */
    private static function time(string $value): string
    {
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim($value)) !== 1) {
            throw new InvalidArgumentException($value);
        }

        return trim($value);
    }

    /**
     * Digits only. "15.000" is refused rather than read as Rp15: Indonesian
     * users write thousands with a dot.
     */
    private static function wholeRupiah(string $value): string
    {
        if (preg_match('/^\d+$/', trim($value)) !== 1) {
            throw new InvalidArgumentException($value);
        }

        return Rupiah::of(trim($value));
    }

    /**
     * 0 to 100, at most two decimals with a dot ("2.5").
     */
    private static function percent(string $value): string
    {
        if (preg_match('/^\d+(\.\d{1,2})?$/', trim($value)) !== 1 || bccomp(trim($value), '100', 2) === 1) {
            throw new InvalidArgumentException($value);
        }

        return Rupiah::of(trim($value));
    }
}
