<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * core.alerts.manage (System Status, decision ISO-F): Superadmin, Admin
 * Cabang, NOC. New tenants get it from RoleMatrix through RbacProvisioner;
 * this grants it to the roles that already exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insertOrIgnore(['name' => 'core.alerts.manage', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        $permissionId = DB::table('permissions')->where('name', 'core.alerts.manage')->where('guard_name', 'web')->value('id');

        $rows = DB::table('roles')->whereIn('name', ['superadmin', 'admin_cabang', 'noc'])->where('guard_name', 'web')->pluck('id')
            ->map(fn ($roleId) => ['permission_id' => $permissionId, 'role_id' => $roleId])->all();
        DB::table('role_has_permissions')->insertOrIgnore($rows);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'core.alerts.manage')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
