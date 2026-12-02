<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\SystemAlert;
use App\Shared\Queue\FailureAlert;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

/**
 * Alerts for the NOC on System Status (decision ISO-F). Any module may
 * raise one; only Core writes system_alerts.
 */
class SystemAlerts
{
    public const BUSY_QUEUE_SIZE = 500;

    public function __construct(private TenantContext $tenantContext) {}

    /**
     * Opens an alert, or adds to the open one with the same dedup key.
     */
    public function raise(FailureAlert $alert, ?string $error = null, ?string $failedJobUuid = null): SystemAlert
    {
        return $this->tenantContext->run($alert->tenantId, function () use ($alert, $error, $failedJobUuid): SystemAlert {
            $values = [
                'title' => $alert->title,
                'context' => $alert->context ?: null,
                'error' => $error === null ? null : Str::limit($error, 2000),
                'failed_job_uuid' => $failedJobUuid,
                'last_seen_at' => now(),
            ];

            for ($attempt = 1; ; $attempt++) {
                try {
                    return DB::transaction(function () use ($alert, $values): SystemAlert {
                        $open = SystemAlert::query()->open()->where('dedup_key', $alert->dedupKey)->lockForUpdate()->first();

                        if ($open !== null) {
                            $open->update([...$values, 'occurrences' => $open->occurrences + 1]);

                            return $open;
                        }

                        return SystemAlert::query()->create([
                            ...$values, 'tenant_id' => $alert->tenantId, 'type' => $alert->type, 'dedup_key' => $alert->dedupKey,
                        ]);
                    });
                } catch (UniqueConstraintViolationException $exception) {
                    if ($attempt === 2) {
                        throw $exception;
                    }
                }
            }
        });
    }

    /**
     * Open alerts of the current tenant, newest first.
     *
     * @return Collection<int, SystemAlert>
     */
    public function open(): Collection
    {
        return SystemAlert::query()->open()->latest('last_seen_at')->latest('id')->get();
    }

    public function openCount(): int
    {
        return SystemAlert::query()->open()->count();
    }

    /**
     * Puts the failed job back on its queue (queue:retry) and closes the
     * alert. A new failure opens a new alert.
     *
     * @return bool false when the failed job is no longer stored
     */
    public function retry(SystemAlert $alert, int $userId): bool
    {
        if ($alert->failed_job_uuid === null || ! DB::table('failed_jobs')->where('uuid', $alert->failed_job_uuid)->exists()) {
            return false;
        }

        Artisan::call('queue:retry', ['id' => [$alert->failed_job_uuid]]);
        $this->close($alert, $userId, SystemAlert::RETRIED);

        return true;
    }

    /**
     * Closes the alert without retrying, e.g. after the NOC fixed it by hand.
     */
    public function dismiss(SystemAlert $alert, int $userId): void
    {
        $this->close($alert, $userId, SystemAlert::DISMISSED);
    }

    /**
     * Whole-server queue state, for Superadmin only: it is not per tenant.
     *
     * @return array{pending: int, failed: int, busy: bool}
     */
    public function queueHealth(): array
    {
        $pending = Queue::size();

        return [
            'pending' => $pending,
            'failed' => DB::table('failed_jobs')->count(),
            'busy' => $pending >= self::BUSY_QUEUE_SIZE,
        ];
    }

    private function close(SystemAlert $alert, int $userId, string $resolution): void
    {
        $alert->update(['resolved_at' => now(), 'resolved_by' => $userId, 'resolution' => $resolution]);
    }
}
