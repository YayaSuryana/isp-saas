<?php

namespace App\Modules\Network\Integrations;

/**
 * Snapshot of /system/resource. Memory in bytes.
 */
final readonly class RouterResources
{
    public function __construct(
        public int $cpuLoadPercent,
        public int $totalMemoryBytes,
        public int $freeMemoryBytes,
        public int $uptimeSeconds,
        public string $boardName,
        public string $version,
    ) {}
}
