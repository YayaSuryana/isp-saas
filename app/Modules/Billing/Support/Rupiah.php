<?php

namespace App\Modules\Billing\Support;

use InvalidArgumentException;

/**
 * Exact rupiah arithmetic with bcmath on decimal strings ("120000.00").
 * Never float. Invoice amounts are whole rupiah: prorate and percentage
 * penalties round half up, tax rounds down (decision BIL-D).
 */
final class Rupiah
{
    private const WORK_SCALE = 6;

    /**
     * @param  string|int  $value  a decimal such as "120000", "120000.5", 120000
     */
    public static function of(string|int $value): string
    {
        $value = trim((string) $value);

        if (preg_match('/^-?\d+(\.\d+)?$/', $value) !== 1) {
            throw new InvalidArgumentException("Bukan angka desimal: {$value}");
        }

        return bcadd($value, '0', 2);
    }

    public static function add(string ...$values): string
    {
        return array_reduce($values, fn (string $sum, string $value): string => bcadd($sum, $value, 2), '0.00');
    }

    public static function subtract(string $from, string $value): string
    {
        return bcsub($from, $value, 2);
    }

    /**
     * price × days ÷ daysInPeriod, rounded half up to whole rupiah.
     */
    public static function prorate(string $price, int $days, int $daysInPeriod): string
    {
        $exact = bcdiv(bcmul($price, (string) $days, self::WORK_SCALE), (string) $daysInPeriod, self::WORK_SCALE);

        return self::roundHalfUp($exact);
    }

    /**
     * base × percent ÷ 100, rounded down to whole rupiah (tax).
     */
    public static function percentRoundedDown(string $base, string $percent): string
    {
        return self::roundDown(bcdiv(bcmul($base, $percent, self::WORK_SCALE), '100', self::WORK_SCALE));
    }

    /**
     * base × percent ÷ 100, rounded half up to whole rupiah (penalty).
     */
    public static function percentRoundedHalfUp(string $base, string $percent): string
    {
        return self::roundHalfUp(bcdiv(bcmul($base, $percent, self::WORK_SCALE), '100', self::WORK_SCALE));
    }

    public static function multiply(string $amount, int $times): string
    {
        return bcmul($amount, (string) $times, 2);
    }

    public static function min(string $a, string $b): string
    {
        return bccomp($a, $b, 2) <= 0 ? $a : $b;
    }

    public static function isPositive(string $value): bool
    {
        return bccomp($value, '0', 2) === 1;
    }

    /**
     * Amounts here are never negative, so truncating is rounding down.
     */
    public static function roundDown(string $value): string
    {
        return bcadd(bcadd($value, '0', 0), '0', 2);
    }

    public static function roundHalfUp(string $value): string
    {
        return self::roundDown(bcadd($value, '0.5', self::WORK_SCALE));
    }

    /**
     * "Rp329.000" (same display as the Wallet screens); cents only when present.
     */
    public static function format(string $amount): string
    {
        [$whole, $cents] = explode('.', bcadd($amount, '0', 2));

        return 'Rp'.number_format((int) $whole, 0, ',', '.').($cents === '00' ? '' : ','.$cents);
    }
}
