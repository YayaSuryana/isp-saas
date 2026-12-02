<?php

namespace App\Modules\Device\Integrations;

use DateTimeImmutable;

/**
 * A device known to GenieACS (acs_devices columns). pppoeUsername is the
 * PPPoE account stored on the ONT, used to link the device to a customer
 * service (decision ACS-B); null when the device does not report one.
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
        public ?string $pppoeUsername = null,
    ) {}
}
