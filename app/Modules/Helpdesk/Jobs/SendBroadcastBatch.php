<?php

namespace App\Modules\Helpdesk\Jobs;

use App\Modules\Helpdesk\Services\BroadcastService;
use App\Shared\Queue\AlertsOnFailure;
use App\Shared\Queue\FailureAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * One batch of a broadcast (BroadcastService::runBatch, which keeps two
 * batches of one broadcast from running at once); a stale or duplicate job
 * does nothing.
 * Queued after commit, so it sees the broadcast that queued it.
 */
class SendBroadcastBatch implements AlertsOnFailure, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public int $timeout = 600;

    public function __construct(public int $tenantId, public int $broadcastId, public int $number)
    {
        $this->afterCommit();
    }

    public function handle(BroadcastService $broadcasts): void
    {
        $broadcasts->runBatch($this->tenantId, $this->broadcastId, $this->number);
    }

    public function failureAlert(Throwable $exception): FailureAlert
    {
        return new FailureAlert(
            $this->tenantId, 'broadcast', "Siaran WhatsApp #{$this->broadcastId} berhenti di batch {$this->number}",
            "broadcast:{$this->broadcastId}", ['broadcast_id' => $this->broadcastId, 'batch' => $this->number],
        );
    }
}
