<?php

namespace Tests\Feature\Tenancy;

use App\Modules\Billing\Models\CashAccount;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Device\Models\InventoryItem;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Network\Models\Router;
use App\Shared\Tenancy\BelongsToBranch;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\Exceptions\BranchMismatchException;
use App\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Branch scope per user (docs/rbac.md R1): a user with branch_id only sees
 * and changes rows of that branch; a user without branch_id sees the tenant.
 */
class BranchScopeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function branchModels(): array
    {
        $models = [Area::class, User::class, Customer::class, Router::class, CashAccount::class, InventoryItem::class, Ticket::class];

        return array_combine(array_map(fn (string $class): string => class_basename($class), $models), array_map(fn (string $class): array => [$class], $models));
    }

    public function test_every_model_with_branch_id_uses_the_branch_scope(): void
    {
        $listed = array_column(self::branchModels(), 0);

        foreach (glob(app_path('Modules/*/Models/*.php')) ?: [] as $file) {
            $module = basename(dirname($file, 2));
            $class = 'App\\Modules\\'.$module.'\\Models\\'.basename($file, '.php');
            $model = new $class;

            if ($module === 'Core' && in_array(basename($file, '.php'), ['Branch'], true)) {
                continue;
            }

            if (Schema::hasColumn($model->getTable(), 'branch_id')) {
                $this->assertContains($class, $listed, "{$class} punya branch_id, tambahkan ke branchModels().");
                $this->assertContains(BelongsToBranch::class, class_uses_recursive($class), "{$class} belum memakai BelongsToBranch.");
            }
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    #[DataProvider('branchModels')]
    public function test_branch_user_only_sees_and_changes_rows_of_their_branch(string $modelClass): void
    {
        $tenant = Tenant::factory()->create();
        $branchX = Branch::factory()->create(['tenant_id' => $tenant->id]);
        $branchY = Branch::factory()->create(['tenant_id' => $tenant->id]);

        $rowX = $modelClass::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => $branchX->id]);
        $rowY = $modelClass::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => $branchY->id]);
        $newRow = $modelClass::factory()->make(['tenant_id' => $tenant->id, 'branch_id' => $branchY->id]);

        app(TenantContext::class)->set($tenant->id);
        $branch = app(BranchContext::class);
        $branch->set($branchX->id);

        $this->assertNotNull($modelClass::find($rowX->getKey()));
        $this->assertNull($modelClass::find($rowY->getKey()), "{$modelClass}: membaca baris cabang lain.");
        $this->assertSame(0, $modelClass::query()->where('branch_id', $branchY->id)->count());
        $this->assertSame(0, $modelClass::query()->whereKey($rowY->getKey())->delete());

        $this->assertBranchMismatch($modelClass, 'mengubah baris cabang lain', fn () => (clone $rowY)->forceFill(['branch_id' => $branchX->id])->save());
        $this->assertBranchMismatch($modelClass, 'memindahkan baris ke cabang lain', fn () => (clone $rowX)->forceFill(['branch_id' => $branchY->id])->save());
        $this->assertBranchMismatch($modelClass, 'menghapus baris cabang lain', fn () => (clone $rowY)->delete());
        $this->assertBranchMismatch($modelClass, 'membuat baris untuk cabang lain', fn () => (clone $newRow)->save());

        $newRow->setAttribute('branch_id', null);
        $newRow->save();
        $this->assertSame($branchX->id, (int) $newRow->getAttribute('branch_id'), "{$modelClass}: branch_id tidak diisi dari cabang pengguna.");

        $branch->clear();
        $this->assertNotNull($modelClass::find($rowY->getKey()), "{$modelClass}: pengguna tanpa cabang harus melihat seluruh tenant.");
    }

    public function test_http_request_uses_the_branch_of_the_logged_in_user(): void
    {
        Route::middleware(['web', 'auth'])->get('_test/branch/customers', fn () => Customer::query()->orderBy('id')->pluck('id'));

        $branchUser = User::factory()->create();
        $tenantId = $branchUser->tenant_id;
        $otherBranch = Branch::factory()->create(['tenant_id' => $tenantId]);
        $own = Customer::factory()->create(['tenant_id' => $tenantId, 'branch_id' => $branchUser->branch_id]);
        $other = Customer::factory()->create(['tenant_id' => $tenantId, 'branch_id' => $otherBranch->id]);
        $tenantUser = User::factory()->create(['tenant_id' => $tenantId, 'branch_id' => null, 'area_id' => null]);

        $this->actingAs($branchUser)->getJson('/_test/branch/customers')->assertExactJson([$own->id]);
        $this->actingAs($tenantUser)->getJson('/_test/branch/customers')->assertExactJson([$own->id, $other->id]);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function assertBranchMismatch(string $modelClass, string $action, Closure $callback): void
    {
        try {
            $callback();
        } catch (BranchMismatchException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail("{$modelClass}: {$action} seharusnya ditolak.");
    }
}
