<?php

namespace App\Modules\Network\Jobs;

use App\Modules\Network\Integrations\RouterConnection;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Models\Router;
use App\Shared\Queue\AlertsOnFailure;
use App\Shared\Queue\FailureAlert;
use App\Shared\Queue\Retry;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Cuts a PPPoE session so the customer reconnects and gets the current
 * RADIUS state (decision ISO-A). RADIUS is already correct when this runs;
 * if the router cannot be reached, the change applies at the next
 * reconnect. Tries with backoff (ISO-E); after the last one the NOC gets
 * an alert, because the customer keeps the old state until reconnecting.
 */
class DisconnectServiceSession implements AlertsOnFailure, ShouldQueue
{
    use Queueable;

    public int $tries = Retry::TRIES;

    /** @var list<int> */
    public array $backoff = Retry::BACKOFF;

    public int $timeout = 60;

    public function __construct(
        public int $tenantId,
        public int $routerId,
        public string $username,
    ) {}

    public function handle(RouterDriver $driver, TenantContext $tenantContext): void
    {
        $router = $tenantContext->run($this->tenantId, fn () => Router::query()->find($this->routerId));

        if ($router === null) {
            return;
        }

        $driver->disconnectSession(
            new RouterConnection($router->ip_address, $router->api_port, $router->api_user, $router->api_password),
            $this->username,
        );
    }

    public function failureAlert(Throwable $exception): FailureAlert
    {
        return new FailureAlert(
            $this->tenantId, 'router_disconnect', "Sesi PPPoE {$this->username} tidak bisa diputus",
            "router_disconnect:{$this->routerId}:{$this->username}", ['username' => $this->username, 'router_id' => $this->routerId],
        );
    }
}
