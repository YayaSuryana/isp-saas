<?php

namespace App\Modules\Customer\Services;

/**
 * What other modules may know about one internet service (RADIUS
 * provisioning in Network). The password is the PPPoE password, stored in
 * plain text because FreeRADIUS reads it (decision Rahasia).
 */
final readonly class InternetServiceRecord
{
    public function __construct(
        public int $id,
        public int $tenantId,
        public string $username,
        public string $password,
        public ?string $staticIp,
        public CustomerStatus $status,
        public int $routerId,
        public int $routerProfileId,
    ) {}
}
