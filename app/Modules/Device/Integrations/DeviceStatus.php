<?php

namespace App\Modules\Device\Integrations;

use DateTimeImmutable;

final readonly class DeviceStatus
{
    public function __construct(
        public string $deviceId,
        public bool $online,
        public ?DateTimeImmutable $lastInformAt,
        public ?string $ssid = null,
        public ?int $uptimeSeconds = null,
    ) {}
}
