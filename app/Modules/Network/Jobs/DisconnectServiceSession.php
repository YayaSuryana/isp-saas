<?php

namespace App\Modules\Network\Jobs;

use App\Modules\Network\Integrations\RouterConnection;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Models\Router;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cuts a PPPoE session so the customer reconnects and gets the current
 * RADIUS state (decision ISO-A). RADIUS is already correct when this runs;
 * if the router cannot be reached, the change applies at the next
 * reconnect, and the failure is logged after the last try.
 */
class DisconnectServiceSession implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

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

    public function failed(?Throwable $exception): void
    {
        Log::warning('Sesi PPPoE tidak bisa diputus; perubahan berlaku saat pelanggan tersambung ulang.', [
            'tenant_id' => $this->tenantId, 'router_id' => $this->routerId, 'username' => $this->username,
            'error' => $exception?->getMessage(),
        ]);
    }
}
