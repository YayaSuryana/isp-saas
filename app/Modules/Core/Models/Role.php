<?php

namespace App\Modules\Core\Models;

use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Role per tenant, or global when tenant_id is NULL (only Superadmin,
 * docs/rbac.md R6).
 *
 * Deliberately without BelongsToTenant: that scope would hide global roles.
 * spatie/laravel-permission filters roles on tenant_id itself (teams mode,
 * team id from TenantTeamResolver).
 */
class Role extends SpatieRole {}
