<?php

namespace App\Modules\Device\Integrations;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * SSID 1–32 characters, WPA2 password 8–63 characters.
 */
final readonly class WifiSettings
{
    public function __construct(
        public string $ssid,
        #[SensitiveParameter] public string $password,
    ) {
        $ssidLength = mb_strlen($ssid);
        $passwordLength = strlen($password);

        if ($ssidLength < 1 || $ssidLength > 32) {
            throw new InvalidArgumentException('SSID harus 1 sampai 32 karakter.');
        }

        if ($passwordLength < 8 || $passwordLength > 63) {
            throw new InvalidArgumentException('Password Wi-Fi harus 8 sampai 63 karakter.');
        }
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['ssid' => $this->ssid, 'password' => '***'];
    }
}
