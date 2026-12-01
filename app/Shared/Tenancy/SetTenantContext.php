<?php

namespace App\Shared\Tenancy;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the active tenant from the authenticated user. Runs before
 * SubstituteBindings so route model binding is already tenant-scoped.
 */
class SetTenantContext
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof Model && $user->getAttribute('tenant_id') !== null) {
            $this->context->set((int) $user->getAttribute('tenant_id'));
        }

        return $next($request);
    }
}
