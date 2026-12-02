<?php

namespace App\Modules\Network\Listeners;

use App\Modules\Customer\Services\InternetServiceChanged;
use App\Modules\Customer\Services\InternetServiceDirectory;
use App\Modules\Network\Jobs\DisconnectServiceSession;
use App\Modules\Network\Services\RadiusProvisioner;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Brings RADIUS in line with a changed internet service, then cuts the
 * running session when the customer must reconnect with the new state
 * (isolated, restored, terminated, deleted): decision ISO-A.
 */
class SyncInternetServiceToRadius implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(
        private RadiusProvisioner $provisioner,
        private InternetServiceDirectory $services,
        private TenantContext $tenantContext,
    ) {}

    public function handle(InternetServiceChanged $event): void
    {
        $this->tenantContext->run($event->tenantId, function () use ($event): void {
            if ($event->previousUsername !== null) {
                $this->provisioner->removeUser($event->previousUsername);
            }

            $service = $event->deleted ? null : $this->services->find($event->serviceId);

            if ($service === null) {
                $this->provisioner->removeUser($event->username);
            } else {
                $this->provisioner->syncService($service);
            }
        });

        if ($event->requiresReconnect()) {
            DisconnectServiceSession::dispatch($event->tenantId, $event->routerId, $event->previousUsername ?? $event->username);
        }
    }
}
