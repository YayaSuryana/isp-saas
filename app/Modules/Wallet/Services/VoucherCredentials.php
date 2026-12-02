<?php

namespace App\Modules\Wallet\Services;

/**
 * Random voucher usernames and passwords that are easy to read and type:
 * lowercase letters and digits without look-alikes (0/o, 1/l/i).
 *
 * Usernames are "v" + 7 characters (decision Q2): internet services must
 * not use this pattern, so voucher and PPPoE logins never collide in RADIUS.
 */
class VoucherCredentials
{
    public const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public const USERNAME_PATTERN = '/^v[abcdefghjkmnpqrstuvwxyz23456789]{7}$/';

    public const PASSWORD_LENGTH = 6;

    public function username(): string
    {
        return 'v'.$this->randomString(7);
    }

    public function password(): string
    {
        return $this->randomString(self::PASSWORD_LENGTH);
    }

    /**
     * For the Customer module: a service username in voucher form is refused.
     */
    public static function isVoucherUsername(string $username): bool
    {
        return preg_match(self::USERNAME_PATTERN, $username) === 1;
    }

    protected function randomString(int $length): string
    {
        $last = strlen(self::ALPHABET) - 1;
        $characters = '';

        for ($index = 0; $index < $length; $index++) {
            $characters .= self::ALPHABET[random_int(0, $last)];
        }

        return $characters;
    }
}
