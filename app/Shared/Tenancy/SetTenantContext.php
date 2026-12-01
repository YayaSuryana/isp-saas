<?php

namespace App\Shared\Tenancy;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the active tenant and branch from the authenticated user. Runs before
 * SubstituteBindings so route model binding is already tenant-scoped.
 */
class SetTenantContext
{
    public function __construct(private TenantContext $context, private BranchContext $branch) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof Model && $user->getAttribute('tenant_id') !== null) {
            $this->context->set((int) $user->getAttribute('tenant_id'));

            $branchId = $user->getAttribute('branch_id');
            $this->branch->set($branchId === null ? null : (int) $branchId);
        }

        return $next($request);
    }
}
