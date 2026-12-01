<?php

namespace Tests\Feature\Tenancy;

use App\Modules\Core\Models\Permission;
use App\Modules\Core\Models\Role;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Shared\Tenancy\BelongsToTenant;
use App\Shared\Tenancy\Exceptions\TenantMismatchException;
use App\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cross-tenant authorization test (arsitektur.md Tabel 5, Keamanan): a user
 * of tenant A cannot read, change, or delete rows of tenant B. Runs for
 * every model in app/Modules/*\/Models, so a new model is covered as soon
 * as it exists.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Models of global tables, which have no tenant_id.
     *
     * @var list<class-string<Model>>
     */
    private const GLOBAL_MODELS = [Tenant::class, Permission::class];

    /**
     * Models isolated by spatie/laravel-permission teams instead of
     * BelongsToTenant, because global roles have tenant_id NULL. Covered by
     * tests/Feature/Rbac/RbacProvisionerTest.
     *
     * @var list<class-string<Model>>
     */
    private const SPATIE_TEAM_MODELS = [Role::class];

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function tenantModels(): array
    {
        $models = [];

        foreach (glob(dirname(__DIR__, 3).'/app/Modules/*/Models/*.php') ?: [] as $file) {
            $module = basename(dirname($file, 2));
            $class = 'App\\Modules\\'.$module.'\\Models\\'.basename($file, '.php');

            if (! in_array($class, [...self::GLOBAL_MODELS, ...self::SPATIE_TEAM_MODELS], true)) {
                $models[$module.'\\'.basename($file, '.php')] = [$class];
            }
        }

        return $models;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    #[DataProvider('tenantModels')]
    public function test_tenant_a_cannot_read_change_or_delete_rows_of_tenant_b(string $modelClass): void
    {
        $table = (new $modelClass)->getTable();
        $this->assertTrue(Schema::hasColumn($table, 'tenant_id'), "{$modelClass}: tabel {$table} tidak punya tenant_id. Tambahkan ke GLOBAL_MODELS bila memang tabel global.");

        $userA = User::factory()->create();
        $tenantA = $userA->tenant_id;
        $tenantB = Tenant::factory()->create()->id;

        $rowB = $modelClass::factory()->create(['tenant_id' => $tenantB]);
        $key = $rowB->getKey();
        $newRowForB = $modelClass::factory()->make(['tenant_id' => $tenantB]);
        $newRowForA = $modelClass::factory()->make(['tenant_id' => $tenantA]);

        $this->actingAs($userA);
        app(TenantContext::class)->set($tenantA);

        $this->assertNull($modelClass::find($key), "{$modelClass}: find() membaca baris tenant lain.");
        $this->assertFalse($modelClass::query()->whereKey($key)->exists(), "{$modelClass}: exists() melihat baris tenant lain.");
        $this->assertSame(0, $modelClass::query()->where('tenant_id', $tenantB)->count(), "{$modelClass}: count() menghitung baris tenant lain.");
        $this->assertSame(0, $modelClass::query()->whereKey($key)->update(['tenant_id' => $tenantA]), "{$modelClass}: update() lewat query mengubah baris tenant lain.");
        $this->assertSame(0, $modelClass::query()->whereKey($key)->delete(), "{$modelClass}: delete() lewat query menghapus baris tenant lain.");

        $this->assertTenantMismatch($modelClass, 'mengubah instance milik tenant lain', fn () => (clone $rowB)->forceFill(['tenant_id' => $tenantA])->save());
        $this->assertTenantMismatch($modelClass, 'menghapus instance milik tenant lain', fn () => (clone $rowB)->delete());
        $this->assertTenantMismatch($modelClass, 'membuat baris untuk tenant lain', fn () => $newRowForB->save());

        $this->assertDatabaseHas($table, [$rowB->getKeyName() => $key, 'tenant_id' => $tenantB]);

        if (! $newRowForA->tenantIdFilledByDatabase()) {
            $newRowForA->setAttribute('tenant_id', null);
        }
        $newRowForA->save();
        $this->assertSame($tenantA, (int) $newRowForA->getAttribute('tenant_id'), "{$modelClass}: tenant_id tidak diisi dari tenant aktif.");
        $this->assertNotNull($modelClass::find($newRowForA->getKey()), "{$modelClass}: baris tenant sendiri tidak terbaca.");

        $this->assertContains(BelongsToTenant::class, class_uses_recursive($modelClass), "{$modelClass} belum memakai BelongsToTenant.");
    }

    public function test_global_models_have_no_tenant_id(): void
    {
        foreach (self::GLOBAL_MODELS as $modelClass) {
            $this->assertFalse(Schema::hasColumn((new $modelClass)->getTable(), 'tenant_id'), "{$modelClass} punya tenant_id, keluarkan dari GLOBAL_MODELS.");
            $this->assertNotContains(BelongsToTenant::class, class_uses_recursive($modelClass));
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function assertTenantMismatch(string $modelClass, string $action, Closure $callback): void
    {
        try {
            $callback();
        } catch (TenantMismatchException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail("{$modelClass}: {$action} seharusnya ditolak.");
    }
}
