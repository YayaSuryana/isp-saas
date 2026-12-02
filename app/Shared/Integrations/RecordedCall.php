<?php

namespace App\Shared\Integrations;

/**
 * One call made to a fake driver.
 */
final readonly class RecordedCall
{
    /**
     * @param  list<mixed>  $arguments
     */
    public function __construct(
        public string $method,
        public array $arguments,
        public float $calledAt,
    ) {}
}
