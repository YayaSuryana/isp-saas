<?php

namespace Tests\Feature\Tenancy;

use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\AuditLogTenantBypassRecorder;
use App\Modules\Core\Services\RbacProvisioner;
use App\Shared\Tenancy\Exceptions\MissingTenantContextException;
use App\Shared\Tenancy\Exceptions\TenantBypassDeniedException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class TenantContextTest extends TestCase
{
    use RefreshDatabase;

    private TenantContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->context = app(TenantContext::class);
    }

    public function test_query_without_active_tenant_fails(): void
    {
        $this->expectException(MissingTenantContextException::class);

        Branch::query()->get();
    }

    public function test_create_without_active_tenant_and_tenant_id_fails(): void
    {
        $this->expectException(MissingTenantContextException::class);

        Branch::create(['name' => 'Cabang', 'code' => 'CB1', 'status' => 'active']);
    }

    public function test_run_restores_previous_tenant_after_an_exception(): void
    {
        $this->context->set(1);

        try {
            $this->context->run(2, function (): never {
                $this->assertSame(2, $this->context->id());

                throw new RuntimeException('gagal');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(1, $this->context->id());
    }

    public function test_without_tenant_scope_requires_a_reason(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->context->withoutTenantScope(' ', fn () => null);
    }

    public function test_without_tenant_scope_reads_across_tenants_and_records_it_in_audit_logs(): void
    {
        $superadmin = $this->userWithRole(SystemRole::Superadmin);
        $otherBranch = Branch::factory()->create();
        $this->actingAs($superadmin);
        $this->context->set($superadmin->tenant_id);

        $found = $this->context->withoutTenantScope('laporan lintas tenant', fn () => Branch::find($otherBranch->id));

        $this->assertTrue($found->is($otherBranch));
        $this->assertNull(Branch::find($otherBranch->id), 'Scope harus aktif lagi setelah withoutTenantScope selesai.');

        $log = DB::table('audit_logs')->where('action', AuditLogTenantBypassRecorder::ACTION)->sole();
        $this->assertSame($superadmin->tenant_id, $log->tenant_id);
        $this->assertSame($superadmin->id, $log->user_id);
        $this->assertSame(
            ['reason' => 'laporan lintas tenant', 'active_tenant_id' => $superadmin->tenant_id],
            json_decode($log->new_values, true),
        );
    }

    public function test_without_tenant_scope_without_user_is_written_to_the_application_log(): void
    {
        Log::spy();

        $this->context->withoutTenantScope('perintah console', fn () => Branch::query()->count());

        Log::shouldHaveReceived('info')->once()->with('tenant_scope_bypass', [
            'reason' => 'perintah console',
            'tenant_id' => null,
            'user_id' => null,
        ]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_without_tenant_scope_is_denied_for_users_other_than_superadmin(): void
    {
        $adminCabang = $this->userWithRole(SystemRole::AdminCabang);
        $otherBranch = Branch::factory()->create();
        $this->actingAs($adminCabang);
        $this->context->set($adminCabang->tenant_id);

        try {
            $this->context->withoutTenantScope('coba lintas tenant', fn () => Branch::find($otherBranch->id));
            $this->fail('Admin Cabang seharusnya tidak boleh membaca lintas tenant.');
        } catch (TenantBypassDeniedException) {
            $this->assertFalse($this->context->isBypassed());
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    private function userWithRole(SystemRole $role): User
    {
        $user = User::factory()->create(['branch_id' => null, 'area_id' => null]);

        $provisioner = app(RbacProvisioner::class);
        $provisioner->provisionPlatform();
        $provisioner->provisionTenant($user->tenant_id);
        $this->context->run($user->tenant_id, fn () => $user->assignRole($role->value));

        return $user;
    }
}
