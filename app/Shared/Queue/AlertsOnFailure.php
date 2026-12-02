<?php

namespace App\Shared\Queue;

use Throwable;

/**
 * A queued job whose permanent failure (every try used) must reach the
 * NOC, not only the log. Core listens to JobFailed and stores the alert
 * with the failed job's UUID, so it can be retried from System Status.
 */
interface AlertsOnFailure
{
    public function failureAlert(Throwable $exception): FailureAlert;
}
