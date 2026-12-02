<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * billing.cashier (Kasir, decision PAY-C): only Keuangan. New tenants get it
 * from RoleMatrix through RbacProvisioner; this grants it to the Keuangan
 * roles that already exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insertOrIgnore(['name' => 'billing.cashier', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        $permissionId = DB::table('permissions')->where('name', 'billing.cashier')->where('guard_name', 'web')->value('id');

        $rows = DB::table('roles')->where('name', 'keuangan')->where('guard_name', 'web')->pluck('id')
            ->map(fn ($roleId) => ['permission_id' => $permissionId, 'role_id' => $roleId])->all();
        DB::table('role_has_permissions')->insertOrIgnore($rows);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'billing.cashier')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
