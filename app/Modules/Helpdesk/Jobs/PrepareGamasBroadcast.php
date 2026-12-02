<?php

namespace App\Modules\Helpdesk\Jobs;

use App\Modules\Helpdesk\Services\GamasService;
use App\Shared\Queue\AlertsOnFailure;
use App\Shared\Queue\FailureAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Lists the recipients of a GAMAS notice and starts sending, outside the
 * web request. Idempotent (recipients keyed per customer).
 */
class PrepareGamasBroadcast implements AlertsOnFailure, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public int $timeout = 300;

    public function __construct(public int $tenantId, public int $broadcastId)
    {
        $this->afterCommit();
    }

    public function handle(GamasService $gamas): void
    {
        $gamas->prepare($this->tenantId, $this->broadcastId);
    }

    public function failureAlert(Throwable $exception): FailureAlert
    {
        return new FailureAlert(
            $this->tenantId, 'broadcast', "Penerima siaran GAMAS #{$this->broadcastId} gagal disiapkan",
            "broadcast:{$this->broadcastId}", ['broadcast_id' => $this->broadcastId],
        );
    }
}
