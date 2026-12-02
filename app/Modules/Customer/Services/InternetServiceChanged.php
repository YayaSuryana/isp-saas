<?php

namespace App\Modules\Customer\Services;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An internet service was created, changed, or deleted. Dispatched after
 * the transaction commits, so listeners (RADIUS provisioning in Network)
 * read the committed row.
 *
 * previousUsername is set when the username changed, so the old RADIUS
 * entries can be removed. previousStatus is null for a new service.
 */
final class InternetServiceChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $serviceId,
        public readonly int $routerId,
        public readonly string $username,
        public readonly ?CustomerStatus $status,
        public readonly ?CustomerStatus $previousStatus,
        public readonly ?string $previousUsername = null,
        public readonly bool $deleted = false,
    ) {}

    /**
     * True when the change should cut the running session, so the customer
     * reconnects with the new state: isolated, restored, or terminated.
     */
    public function requiresReconnect(): bool
    {
        if ($this->deleted) {
            return true;
        }

        if ($this->previousStatus === null || $this->previousStatus === $this->status) {
            return false;
        }

        return $this->status === CustomerStatus::Terminated
            || $this->status === CustomerStatus::Isolated
            || $this->previousStatus === CustomerStatus::Isolated;
    }
}
