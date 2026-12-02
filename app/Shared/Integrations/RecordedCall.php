<?php

namespace App\Shared\Integrations;

/**
 * One call made to a fake driver. calledAt is the application clock in
 * seconds (now(), so Carbon::setTestNow moves it), e.g. to check the gaps
 * between broadcast batches.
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
