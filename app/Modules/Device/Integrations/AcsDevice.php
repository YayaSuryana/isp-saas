<?php

namespace App\Modules\Device\Integrations;

use DateTimeImmutable;

/**
 * A device known to GenieACS (acs_devices columns).
 */
final readonly class AcsDevice
{
    public function __construct(
        public string $id,
        public string $serialNumber,
        public string $vendor,
        public string $productClass,
        public ?string $softwareVersion = null,
        public ?string $macAddress = null,
        public ?DateTimeImmutable $lastInformAt = null,
    ) {}
}
