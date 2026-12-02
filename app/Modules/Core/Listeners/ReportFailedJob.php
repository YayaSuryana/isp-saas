<?php

namespace App\Modules\Core\Listeners;

use App\Modules\Core\Services\SystemAlerts;
use App\Shared\Queue\AlertsOnFailure;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A job that used every try is in failed_jobs (queue worker) and, when it
 * implements AlertsOnFailure, becomes an alert for the NOC with its UUID.
 */
class ReportFailedJob
{
    public function __construct(private SystemAlerts $alerts) {}

    public function handle(JobFailed $event): void
    {
        $command = $this->command($event->job->payload());

        Log::error('Job antrean gagal permanen.', [
            'job' => $event->job->resolveName(), 'uuid' => $event->job->uuid(), 'error' => $event->exception->getMessage(),
        ]);

        if (! $command instanceof AlertsOnFailure) {
            return;
        }

        try {
            $this->alerts->raise($command->failureAlert($event->exception), $event->exception->getMessage(), $event->job->uuid());
        } catch (Throwable $exception) {
            Log::critical('Peringatan NOC untuk job gagal tidak bisa disimpan.', ['uuid' => $event->job->uuid(), 'error' => $exception->getMessage()]);
        }
    }

    /**
     * The job object, or null for an encrypted or unknown payload.
     *
     * @param  array<string, mixed>  $payload
     */
    private function command(array $payload): ?object
    {
        $serialized = $payload['data']['command'] ?? null;

        if (! is_string($serialized) || ! str_starts_with($serialized, 'O:')) {
            return null;
        }

        $command = unserialize($serialized);

        return is_object($command) ? $command : null;
    }
}
