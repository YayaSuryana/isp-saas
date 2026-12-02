<?php

namespace App\Modules\Network\Jobs;

use App\Modules\Customer\Services\InternetServiceDirectory;
use App\Modules\Network\Services\RadiusProvisioner;
use App\Shared\Queue\AlertsOnFailure;
use App\Shared\Queue\FailureAlert;
use App\Shared\Queue\Retry;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Writes one internet service to RADIUS from its current row, then cuts
 * the running session when the customer must reconnect with the new
 * state (decision ISO-A). Reads the service when it runs, so a retry or a
 * late run writes the latest state.
 */
class SyncServiceToRadius implements AlertsOnFailure, ShouldQueue
{
    use Queueable;

    public int $tries = Retry::TRIES;

    /** @var list<int> */
    public array $backoff = Retry::BACKOFF;

    public int $timeout = 60;

    public function __construct(
        public int $tenantId,
        public int $serviceId,
        public int $routerId,
        public string $username,
        public ?string $previousUsername,
        public bool $deleted,
        public bool $reconnect,
    ) {}

    public function handle(RadiusProvisioner $provisioner, InternetServiceDirectory $services, TenantContext $tenantContext): void
    {
        $tenantContext->run($this->tenantId, function () use ($provisioner, $services): void {
            if ($this->previousUsername !== null) {
                $provisioner->removeUser($this->previousUsername);
            }

            $service = $this->deleted ? null : $services->find($this->serviceId);

            if ($service === null) {
                $provisioner->removeUser($this->username);
            } else {
                $provisioner->syncService($service);
            }
        });

        if ($this->reconnect) {
            DisconnectServiceSession::dispatch($this->tenantId, $this->routerId, $this->previousUsername ?? $this->username);
        }
    }

    public function failureAlert(Throwable $exception): FailureAlert
    {
        return new FailureAlert(
            $this->tenantId, 'radius_sync', "RADIUS untuk {$this->username} tidak bisa diperbarui",
            "radius_sync:{$this->serviceId}", ['username' => $this->username, 'internet_service_id' => $this->serviceId],
        );
    }
}
