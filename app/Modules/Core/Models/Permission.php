<?php

namespace App\Modules\Core\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Global permission. The list is fixed by RoleMatrix in code; tenants do
 * not create permissions (docs/schema.md Q4).
 */
class Permission extends SpatiePermission {}
