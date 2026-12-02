<?php

namespace App\Modules\Network\Integrations;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * Address and API credentials of one router (routers.ip_address, api_port,
 * api_user, api_password).
 */
final readonly class RouterConnection
{
    public function __construct(
        public string $host,
        public int $port,
        public string $username,
        #[SensitiveParameter] public string $password,
    ) {
        if (trim($host) === '' || $port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Alamat atau port router tidak valid.');
        }
    }

    /**
     * Keeps the password out of dumps and logs.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['host' => $this->host, 'port' => $this->port, 'username' => $this->username, 'password' => '***'];
    }
}
