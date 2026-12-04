<?php

namespace App\Modules\Customer\Services;

/**
 * One internet service of the logged-in customer, for the portal home.
 */
final readonly class PortalService
{
    public function __construct(
        public int $id,
        public string $code,
        public ?string $packageName,
        public CustomerStatus $status,
        public string $serviceType,
        public ?string $staticIp,
    ) {}
}
