<?php

namespace App\Modules\Network\Integrations;

/**
 * A PPP profile as read from the router (router_profiles columns).
 */
final readonly class PppProfile
{
    public function __construct(
        public string $mikrotikId,
        public string $name,
        public ?string $localAddress = null,
        public ?string $remoteAddress = null,
        public ?string $rateLimit = null,
    ) {}
}
