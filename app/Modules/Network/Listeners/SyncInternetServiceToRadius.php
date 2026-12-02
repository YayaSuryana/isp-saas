<?php

namespace App\Modules\Network\Listeners;

use App\Modules\Customer\Services\InternetServiceChanged;
use App\Modules\Network\Jobs\SyncServiceToRadius;

/**
 * Queues the RADIUS sync of a changed internet service. The event is
 * dispatched after commit, so the job never runs for a change that was
 * rolled back; the job carries the retry policy and the NOC alert.
 */
class SyncInternetServiceToRadius
{
    public function handle(InternetServiceChanged $event): void
    {
        SyncServiceToRadius::dispatch(
            $event->tenantId, $event->serviceId, $event->routerId, $event->username,
            $event->previousUsername, $event->deleted, $event->requiresReconnect(),
        );
    }
}
