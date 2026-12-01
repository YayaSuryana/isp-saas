<?php

namespace App\Shared\Tenancy;

use App\Shared\Tenancy\Exceptions\TenantBypassDeniedException;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Holds the active tenant for the current request or job.
 *
 * Registered as a scoped singleton, so every request and every queued job
 * starts without a tenant. Models using BelongsToTenant refuse to query
 * while no tenant is active, except inside withoutTenantScope().
 */
class TenantContext
{
    /**
     * Gate ability checked before a logged-in user may bypass the tenant
     * scope. Defined by the Core module (only Superadmin, decision T-C).
     * Calls without a user (console, queue, webhooks) are not checked.
     */
    public const BYPASS_ABILITY = 'tenant.bypass';

    private ?int $tenantId = null;

    private int $bypassDepth = 0;

    public function __construct(private TenantBypassRecorder $recorder) {}

    public function set(int $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function clear(): void
    {
        $this->tenantId = null;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function has(): bool
    {
        return $this->tenantId !== null;
    }

    public function isBypassed(): bool
    {
        return $this->bypassDepth > 0;
    }

    /**
     * Run the callback as the given tenant, then restore the previous tenant.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function run(int $tenantId, Closure $callback): mixed
    {
        $previous = $this->tenantId;
        $this->tenantId = $tenantId;

        try {
            return $callback();
        } finally {
            $this->tenantId = $previous;
        }
    }

    /**
     * The only sanctioned way to read across tenants. Every call is recorded
     * before the callback runs. Queries must execute inside the callback:
     * a builder returned from it is filtered again when it runs later.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function withoutTenantScope(string $reason, Closure $callback): mixed
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('withoutTenantScope membutuhkan alasan.');
        }

        if (Auth::hasUser() && Gate::denies(self::BYPASS_ABILITY)) {
            throw TenantBypassDeniedException::forCurrentUser();
        }

        $this->recorder->record($reason, $this->tenantId);
        $this->bypassDepth++;

        try {
            return $callback();
        } finally {
            $this->bypassDepth--;
        }
    }
}
