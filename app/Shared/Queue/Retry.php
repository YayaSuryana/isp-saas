<?php

namespace App\Shared\Queue;

/**
 * Retry policy of jobs that touch routers and RADIUS (decision ISO-E):
 * five tries, waiting 30 s, 2 min, 10 min, and 30 min in between, so a
 * router that is down for a while still gets the change.
 */
final class Retry
{
    public const TRIES = 5;

    /** @var list<int> seconds before try 2, 3, 4, 5 */
    public const BACKOFF = [30, 120, 600, 1800];
}
