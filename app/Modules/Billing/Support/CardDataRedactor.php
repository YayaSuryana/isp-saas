<?php

namespace App\Modules\Billing\Support;

/**
 * Removes card data from gateway payloads before they are stored (decision
 * PAY-F): payment_webhook_logs.payload and payments.gateway_response never
 * hold a card number, even masked.
 *
 * - JSON: keys about cards are dropped at any depth; the rest is kept.
 * - Anything else: runs of 13–19 digits (a card number shape) are masked.
 */
final class CardDataRedactor
{
    private const KEY_PATTERN = '/(card|pan$|^pan|cvv|cvc|cvn|expiry|expiration|exp_month|exp_year|security_code)/i';

    public static function payload(string $payload): string
    {
        try {
            $data = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::maskDigits($payload);
        }

        if (! is_array($data)) {
            return self::maskDigits($payload);
        }

        return (string) json_encode(self::array($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function array(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::KEY_PATTERN, $key) === 1) {
                continue;
            }
            $clean[$key] = match (true) {
                is_array($value) => self::array($value),
                is_string($value) => self::maskDigits($value),
                default => $value,
            };
        }

        return $clean;
    }

    private static function maskDigits(string $text): string
    {
        return (string) preg_replace('/(?<!\d)\d{13,19}(?!\d)/', '[disamarkan]', $text);
    }
}
