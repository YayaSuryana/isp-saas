<?php

namespace App\Modules\Billing\Integrations;

use InvalidArgumentException;

/**
 * Rupiah amounts as decimal strings, like decimal(15,2) columns. No floats.
 */
final class Money
{
    public static function normalise(string $amount): string
    {
        if (preg_match('/^\d{1,13}(\.\d{1,2})?$/', $amount) !== 1) {
            throw new InvalidArgumentException("Nominal \"{$amount}\" tidak valid. Contoh: 150000.00.");
        }

        return bcadd($amount, '0', 2);
    }

    public static function positive(string $amount): string
    {
        $normalised = self::normalise($amount);

        if (bccomp($normalised, '0', 2) <= 0) {
            throw new InvalidArgumentException('Nominal harus lebih dari nol.');
        }

        return $normalised;
    }
}
