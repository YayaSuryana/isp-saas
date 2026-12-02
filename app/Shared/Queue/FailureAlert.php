<?php

namespace App\Shared\Queue;

/**
 * What the NOC sees about a job that failed for good.
 *
 * $dedupKey: while an alert with the same key is open, a new failure adds
 * to it instead of opening another one.
 */
final readonly class FailureAlert
{
    /**
     * @param  array<string, scalar|null>  $context
     */
    public function __construct(
        public int $tenantId,
        public string $type,
        public string $title,
        public string $dedupKey,
        public array $context = [],
    ) {}
}
