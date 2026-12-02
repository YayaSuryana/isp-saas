<?php

namespace App\Modules\Network\Integrations;

final readonly class ConnectionResult
{
    public function __construct(
        public string $identity,
        public string $version,
        public int $latencyMilliseconds,
    ) {}
}
