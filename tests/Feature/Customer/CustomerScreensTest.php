<?php

namespace Tests\Feature\Customer;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use Illuminate\Support\Facades\DB;

/**
 * Customers menu: list, detail, create, change, delete per role
 * (docs/rbac.md, Customer), plan limit (CUS-B), delete rule (CUS-D).
 */
class CustomerScreensTest extends CustomerScreenTestCase
{
    private function customer(array $attributes = []): Customer
    {
        return Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id, ...$attributes]);
    }

    public function test_list_shows_customers_with_status_cards_and_filters(): void
    {
        $this->customer(['name' => 'Ani Lestari', 'code' => 'CUST-00001', 'status' => 'active']);
        $this->customer(['name' => 'Dodi Pratama', 'code' => 'CUST-00002', 'status' => 'isolated']);
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $this->get(route('customers.index'))->assertOk()
            ->assertSeeText('Ani Lestari')->assertSeeText('Dodi Pratama')->assertSeeText('2 pelanggan')
            ->assertSee('href="'.route('customers.create').'"', false);
        $this->get(route('customers.index', ['status' => 'isolated']))->assertOk()
            ->assertSeeText('Dodi Pratama')->assertDontSeeText('Ani Lestari');
        $this->get(route('customers.index', ['q' => 'CUST-00001']))->assertOk()
            ->assertSeeText('Ani Lestari')->assertDontSeeText('Dodi Pratama');
    }

    public function test_access_per_role(): void
    {
        $customer = $this->customer();

        $this->signIn($this->userWithRole(SystemRole::Eksekutif));
        $this->get(route('customers.index'))->assertOk()->assertDontSee('href="'.route('customers.create').'"', false);
        $this->get(route('customers.show', $customer))->assertOk()->assertDontSeeText('Ubah data')->assertDontSeeText('Tambah layanan');
        $this->post(route('customers.store'), $this->customerForm())->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Noc));
        $this->post(route('customers.store'), $this->customerForm())->assertForbidden();
        $this->put(route('customers.update', $customer), $this->customerForm(['name' => 'Nama Baru']))->assertRedirect(route('customers.show', $customer));
        $this->delete(route('customers.destroy', $customer))->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('customers.index'))->assertForbidden();
    }

    public function test_technician_creates_a_customer_with_code_and_pending_status(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Teknisi));

        $response = $this->post(route('customers.store'), $this->customerForm());

        $customer = DB::table('customers')->where('name', 'Budi Santoso')->first();
        $response->assertRedirect(route('customers.show', $customer->id));
        $this->assertSame('CUST-00001', $customer->code);
        $this->assertSame('pending', $customer->status);
        $this->assertSame('081234567890', $customer->phone);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'created')->where('auditable_type', (new Customer)->getMorphClass())->count());

        $this->post(route('customers.store'), $this->customerForm(['name' => 'Citra']));
        $this->assertSame('CUST-00002', DB::table('customers')->where('name', 'Citra')->value('code'));
    }

    public function test_validation(): void
    {
        $otherBranch = $this->branch();
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('customers.store'), $this->customerForm([
            'name' => '', 'phone' => '0221234567', 'email' => 'bukan-email', 'identity_type' => 'NPWP', 'branch_id' => $otherBranch->id,
        ]))->assertSessionHasErrors([
            'name' => 'Nama pelanggan wajib diisi.',
            'phone' => 'Nomor telepon harus nomor seluler Indonesia, mis. 081234567890.',
            'email' => 'Format email tidak valid.',
            'identity_type' => 'Jenis identitas tidak valid.',
        ]);
        $this->post(route('customers.store'), $this->customerForm(['branch_id' => $otherBranch->id]))
            ->assertSessionHasErrors(['area_id' => 'Area harus berada di cabang yang dipilih.']);

        $this->assertSame(0, DB::table('customers')->count());
    }

    public function test_plan_limit_counts_customers_that_have_not_stopped(): void
    {
        $this->tenant->update(['max_customers' => 1]);
        $this->customer(['status' => 'terminated']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('customers.store'), $this->customerForm())->assertRedirect();
        $this->from(route('customers.create'))->post(route('customers.store'), $this->customerForm(['name' => 'Kedua']))
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors(['plan' => 'Batas plan tercapai: maksimal 1 pelanggan. Hubungi pengelola platform untuk menaikkan batas.']);

        $this->assertSame(0, DB::table('customers')->where('name', 'Kedua')->count());
    }

    public function test_delete_only_when_every_service_stopped(): void
    {
        $customer = $this->customer(['name' => 'Eko']);
        $service = InternetService::factory()->create(['tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'router_id' => $this->router->id, 'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'status' => 'active']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->from(route('customers.show', $customer))->delete(route('customers.destroy', $customer))
            ->assertSessionHasErrors(['delete' => 'Eko masih punya 1 layanan yang belum berhenti. Hentikan layanannya dulu.']);
        $this->assertNotSoftDeleted('customers', ['id' => $customer->id]);

        $this->patch(route('customers.services.terminate', [$customer, $service]))->assertRedirect();
        $this->delete(route('customers.destroy', $customer))->assertRedirect(route('customers.index'));

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    public function test_branch_user_only_sees_and_creates_in_own_branch(): void
    {
        $otherBranch = $this->branch(['name' => 'Cabang Garut']);
        $this->customer(['name' => 'Warga Bandung']);
        $foreign = $this->customer(['name' => 'Warga Garut', 'branch_id' => $otherBranch->id, 'area_id' => Area::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $otherBranch->id])->id]);
        $this->signIn($this->userWithRole(SystemRole::Teknisi, branch: $this->branchA));

        $this->get(route('customers.index'))->assertOk()->assertSeeText('Warga Bandung')->assertDontSeeText('Warga Garut');
        $this->get(route('customers.show', $foreign))->assertNotFound();

        $this->post(route('customers.store'), $this->customerForm(['branch_id' => $otherBranch->id]))->assertRedirect();
        $this->assertSame($this->branchA->id, DB::table('customers')->where('name', 'Budi Santoso')->value('branch_id'));
    }

    public function test_non_numeric_ids_are_not_found(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->get('/customers/create/services/create')->assertNotFound();
        $this->get('/customers/abc')->assertNotFound();
        $this->get('/settings/branches/abc/edit')->assertNotFound();
        $this->get('/billing/voucher-batches/abc')->assertNotFound();
    }
}
