<?php

namespace Tests\Feature\Tenancy;

use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Core\Services\RbacProvisioner;
use App\Modules\Customer\Models\Customer;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Checks that SetTenantContext sets the tenant from the logged-in user
 * before route model binding, using test-only routes.
 */
class TenantHttpIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;

    private Customer $customerA;

    private Customer $customerB;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->prefix('_test/tenancy')->group(function (): void {
            Route::get('customers', fn () => Customer::query()->pluck('id'));
            Route::get('customers/{customer}', fn (Customer $customer) => $customer->id);
            Route::get('customers/{id}/rename', function (int $id) {
                $customer = app(TenantContext::class)->withoutTenantScope('uji', fn () => Customer::findOrFail($id));
                $customer->update(['name' => 'Diubah']);

                return $customer->id;
            });
        });

        $this->userA = User::factory()->create(['branch_id' => null, 'area_id' => null]);
        $this->customerA = Customer::factory()->create(['tenant_id' => $this->userA->tenant_id]);
        $this->customerB = Customer::factory()->create();
    }

    public function test_list_only_contains_rows_of_the_users_tenant(): void
    {
        $this->actingAs($this->userA)
            ->getJson('/_test/tenancy/customers')
            ->assertOk()
            ->assertExactJson([$this->customerA->id]);
    }

    public function test_route_binding_does_not_find_rows_of_another_tenant(): void
    {
        $this->actingAs($this->userA)->getJson("/_test/tenancy/customers/{$this->customerA->id}")->assertOk();
        $this->actingAs($this->userA)->getJson("/_test/tenancy/customers/{$this->customerB->id}")->assertNotFound();
    }

    public function test_changing_a_row_of_another_tenant_returns_403(): void
    {
        $provisioner = app(RbacProvisioner::class);
        $provisioner->provisionPlatform();
        app(TenantContext::class)->run($this->userA->tenant_id, fn () => $this->userA->assignRole(SystemRole::Superadmin->value));

        $this->actingAs($this->userA)
            ->getJson("/_test/tenancy/customers/{$this->customerB->id}/rename")
            ->assertForbidden();

        $this->assertDatabaseMissing('customers', ['id' => $this->customerB->id, 'name' => 'Diubah']);
    }

    public function test_login_finds_the_user_before_a_tenant_is_active(): void
    {
        $this->assertFalse(app(TenantContext::class)->has());

        $this->assertTrue(Auth::attempt(['email' => $this->userA->email, 'password' => 'password']));
        $this->assertTrue(Auth::user()->is($this->userA));
    }
}
