<?php

namespace App\Modules\Billing\Listeners;

use App\Modules\Billing\Jobs\RestoreService;
use App\Modules\Billing\Models\ServiceIsolation;
use App\Modules\Billing\Services\InvoicePaid;

/**
 * A paid invoice queues the restoration of its service (decision ISO-D).
 * InvoicePaid is dispatched after commit, so the job sees the payment.
 */
class RestoreServiceAfterPayment
{
    public function handle(InvoicePaid $event): void
    {
        RestoreService::dispatch($event->tenantId, $event->internetServiceId, ServiceIsolation::PAID);
    }
}
