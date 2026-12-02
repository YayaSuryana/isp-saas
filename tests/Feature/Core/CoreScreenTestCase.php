<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\RbacProvisioner;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Helpers for the S2.5 settings screens. Assertions read the database
 * through DB::table so they do not depend on the tenant context left by
 * the last request.
 */
abstract class CoreScreenTestCase extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        app(RbacProvisioner::class)->provisionPlatform();
        $this->tenant = $this->makeTenant();
    }

    protected function makeTenant(array $attributes = []): Tenant
    {
        $tenant = Tenant::factory()->create($attributes);
        app(RbacProvisioner::class)->provisionTenant($tenant->id);

        return $tenant;
    }

    protected function userWithRole(SystemRole $role, ?Tenant $tenant = null, ?Branch $branch = null, array $attributes = []): User
    {
        $tenant ??= $this->tenant;

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch?->id,
            'area_id' => null,
            ...$attributes,
        ]);

        app(TenantContext::class)->run($tenant->id, fn () => $user->assignRole($role->value));

        return $user;
    }

    protected function branch(array $attributes = [], ?Tenant $tenant = null): Branch
    {
        return Branch::factory()->create(['tenant_id' => ($tenant ?? $this->tenant)->id, ...$attributes]);
    }

    /**
     * Acting as another user must not keep the previous user's branch.
     */
    protected function signIn(User $user): static
    {
        app(TenantContext::class)->clear();
        app(BranchContext::class)->clear();

        return $this->actingAs($user);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function lastAudit(string $action, string $type): ?array
    {
        $row = DB::table('audit_logs')->where('action', $action)->where('auditable_type', $type)->latest('id')->first();

        if ($row === null) {
            return null;
        }

        return [
            'tenant_id' => $row->tenant_id,
            'user_id' => $row->user_id,
            'auditable_id' => $row->auditable_id,
            'old' => json_decode($row->old_values ?? 'null', true),
            'new' => json_decode($row->new_values ?? 'null', true),
        ];
    }

    /**
     * @return list<string>
     */
    protected function roleNamesOf(User|int $user): array
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $user instanceof User ? $user->id : $user)
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->orderBy('roles.name')
            ->pluck('roles.name')
            ->all();
    }
}
