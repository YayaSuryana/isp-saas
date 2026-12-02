<?php

namespace App\Modules\Device\Integrations;

final readonly class AcsTask
{
    public function __construct(
        public string $id,
        public string $deviceId,
        public AcsTaskStatus $status,
    ) {}
}
