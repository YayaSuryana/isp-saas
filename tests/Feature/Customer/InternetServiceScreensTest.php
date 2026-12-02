<?php

namespace Tests\Feature\Customer;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Network\Integrations\RouterDriver;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;
use App\Modules\Network\Services\RadiusProvisioner;
use Illuminate\Support\Facades\DB;

/**
 * PPPoE services from the customer page: create (pending), activate,
 * isolate/restore (billing.isolate), terminate; customer status follows
 * (CUS-A); RADIUS follows through InternetServiceChanged (S3.4).
 */
class InternetServiceScreensTest extends CustomerScreenTestCase
{
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id, 'name' => 'Budi Santoso', 'status' => 'pending']);
    }

    private function serviceId(): int
    {
        return (int) DB::table('internet_services')->where('customer_id', $this->customer->id)->value('id');
    }

    private function customerStatus(): string
    {
        return (string) DB::table('customers')->where('id', $this->customer->id)->value('status');
    }

    public function test_full_lifecycle_through_the_screens(): void
    {
        $this->tenant->update(['name' => 'ISP Demo Nusantara']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->get(route('customers.services.create', $this->customer))->assertOk()->assertSee('value="nus00001"', false)->assertSeeText('HF-20M');

        $this->post(route('customers.services.store', $this->customer), $this->serviceForm(['static_ip' => '10.10.0.10']))
            ->assertRedirect(route('customers.show', $this->customer));
        $row = DB::table('internet_services')->where('customer_id', $this->customer->id)->first();
        $this->assertSame('SV-00001', $row->code);
        $this->assertSame('pending', $row->status);
        $this->assertSame(0, DB::table('radcheck')->where('username', 'budi01')->count(), 'Layanan menunggu belum boleh login.');
        $this->assertSame('pending', $this->customerStatus());

        $this->patch(route('customers.services.activate', [$this->customer, $row->id]))->assertRedirect();
        $this->assertSame('active', $this->customerStatus());
        $this->assertNotNull(DB::table('internet_services')->where('id', $row->id)->value('installed_at'));
        $this->assertSame(1, DB::table('radcheck')->where('username', 'budi01')->count());

        $this->patch(route('customers.services.isolate', [$this->customer, $row->id]))->assertRedirect();
        $this->assertSame('isolated', $this->customerStatus());
        $this->assertSame(RadiusProvisioner::isolationGroup($this->tenant->id), DB::table('radusergroup')->where('username', 'budi01')->value('groupname'));
        app(RouterDriver::class)->assertCalled('disconnectSession');

        $this->patch(route('customers.services.restore', [$this->customer, $row->id]))->assertRedirect();
        $this->assertSame('active', $this->customerStatus());

        $this->patch(route('customers.services.terminate', [$this->customer, $row->id]))->assertRedirect();
        $this->assertSame('terminated', $this->customerStatus());
        $this->assertSame(0, DB::table('radcheck')->where('username', 'budi01')->count());

        $this->from(route('customers.show', $this->customer))->patch(route('customers.services.activate', [$this->customer, $row->id]))
            ->assertSessionHasErrors(['delete' => 'Layanan SV-00001 berstatus Berhenti, tidak bisa menjadi Aktif.']);
    }

    public function test_isolation_needs_billing_isolate(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));
        $this->post(route('customers.services.store', $this->customer), $this->serviceForm());
        $id = $this->serviceId();
        $this->patch(route('customers.services.activate', [$this->customer, $id]));

        $this->signIn($this->userWithRole(SystemRole::Teknisi));
        $this->patch(route('customers.services.isolate', [$this->customer, $id]))->assertForbidden();
        $this->get(route('customers.show', $this->customer))->assertOk()->assertDontSee('title="Isolir"', false);

        $this->signIn($this->userWithRole(SystemRole::Keuangan));
        $this->get(route('customers.show', $this->customer))->assertOk()->assertSee('title="Isolir"', false);
        $this->patch(route('customers.services.isolate', [$this->customer, $id]))->assertRedirect();
        $this->assertSame('isolated', $this->customerStatus());
    }

    public function test_service_validation(): void
    {
        $otherRouter = Router::factory()->create(['tenant_id' => $this->tenant->id]);
        $otherProfile = RouterProfile::factory()->create(['tenant_id' => $this->tenant->id, 'router_id' => $otherRouter->id]);
        InternetService::factory()->create(['username' => 'dipakai01']);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));

        $this->post(route('customers.services.store', $this->customer), $this->serviceForm(['username' => 'vabcdefg', 'password' => '123', 'static_ip' => '999.1.1.1']))
            ->assertSessionHasErrors([
                'username' => 'Username berpola voucher (v + 7 karakter) disediakan untuk voucher hotspot.',
                'password' => 'Password 6 sampai 32 huruf atau angka.',
                'static_ip' => 'IP statis harus alamat IPv4.',
            ]);
        $this->post(route('customers.services.store', $this->customer), $this->serviceForm(['username' => 'Dipakai01']))
            ->assertSessionHasErrors(['username' => 'Username sudah dipakai layanan lain.']);
        $this->post(route('customers.services.store', $this->customer), $this->serviceForm(['router_id' => $otherRouter->id]))
            ->assertSessionHasErrors(['router_id' => 'Router harus berada di cabang pelanggan.']);
        $this->post(route('customers.services.store', $this->customer), $this->serviceForm(['profile_id' => $otherProfile->id]))
            ->assertSessionHasErrors(['profile_id' => 'Profil harus ada di router yang dipilih.']);

        $this->assertSame(0, DB::table('internet_services')->where('customer_id', $this->customer->id)->count());
    }

    public function test_editing_keeps_the_password_when_left_empty(): void
    {
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));
        $this->post(route('customers.services.store', $this->customer), $this->serviceForm());
        $id = $this->serviceId();

        $this->put(route('customers.services.update', [$this->customer, $id]), $this->serviceForm(['password' => '', 'username' => 'budi02']))
            ->assertRedirect(route('customers.show', $this->customer));

        $row = DB::table('internet_services')->where('id', $id)->first();
        $this->assertSame('budi02', $row->username);
        $this->assertSame('rahasia123', $row->password);
    }

    public function test_service_of_another_customer_is_not_found(): void
    {
        $other = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id]);
        $this->signIn($this->userWithRole(SystemRole::AdminCabang));
        $this->post(route('customers.services.store', $this->customer), $this->serviceForm());

        $this->patch(route('customers.services.terminate', [$other, $this->serviceId()]))->assertNotFound();
    }
}
