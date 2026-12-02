<?php

namespace App\Modules\Network\Integrations;

/**
 * An IP pool as read from the router (ip_pools columns).
 */
final readonly class IpPool
{
    public function __construct(
        public string $mikrotikId,
        public string $name,
        public string $ranges,
        public ?string $nextPool = null,
    ) {}
}
