<?php

namespace Tests\Feature\Schema;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\DB;

class CoreSchemaTest extends SchemaTestCase
{
    public function test_core_tables_exist(): void
    {
        $this->assertTablesExist([
            'tenants', 'branches', 'areas', 'users', 'settings',
            'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
            'audit_logs',
            'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        ]);
    }

    public function test_core_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([Tenant::class, Branch::class, Area::class, User::class, Setting::class, AuditLog::class]);
    }

    public function test_user_factory_keeps_branch_and_area_in_the_same_tenant(): void
    {
        $user = User::factory()->create();

        $this->assertSame($user->tenant_id, $user->branch->tenant_id);
        $this->assertSame($user->tenant_id, $user->area->tenant_id);
    }

    public function test_audit_logs_reject_update_and_delete(): void
    {
        $auditLog = AuditLog::factory()->create();

        $this->assertQueryRejected(
            fn () => DB::table('audit_logs')->where('id', $auditLog->id)->update(['action' => 'changed']),
            'audit_logs is append-only',
        );
        $this->assertQueryRejected(
            fn () => DB::table('audit_logs')->where('id', $auditLog->id)->delete(),
            'audit_logs is append-only',
        );
    }

    public function test_global_role_names_are_unique_even_without_tenant(): void
    {
        $role = ['tenant_id' => null, 'name' => 'superadmin', 'guard_name' => 'web'];
        DB::table('roles')->insert($role);

        $this->assertQueryRejected(fn () => DB::table('roles')->insert($role), 'roles_tenant_id_name_guard_name_unique');
    }
}
