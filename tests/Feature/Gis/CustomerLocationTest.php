<?php

namespace Tests\Feature\Gis;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Customer\Models\Customer;
use App\Modules\Gis\Models\CustomerMap;
use App\Modules\Gis\Models\Odp;
use App\Modules\Gis\Services\CustomerLocations;
use App\Modules\Gis\Services\OdpUnavailableException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * "Lokasi & ODP" on the customer form (decision GIS-B): a prospective
 * customer (status pending) gets a point and one ODP port.
 */
class CustomerLocationTest extends GisTestCase
{
    private Odp $near;

    private Odp $full;

    protected function setUp(): void
    {
        parent::setUp();

        $this->near = $this->odp('ODP-A', -6.9137, 107.6098, ports: 2);
        $this->full = $this->odp('ODP-C', -6.9142, 107.6100, ports: 1);
        $this->connect($this->full);
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));
    }

    private function located(array $overrides = []): array
    {
        return $this->customerForm(['location_section' => '1', 'latitude' => (string) self::LAT, 'longitude' => (string) self::LNG, 'odp_id' => $this->near->id, ...$overrides]);
    }

    private function mapOf(int $customerId): ?object
    {
        return DB::table('customer_maps')->where('customer_id', $customerId)
            ->selectRaw('odp_id, ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng')->first();
    }

    private function newest(): Customer
    {
        return app(TenantContext::class)->run($this->tenant->id, fn () => Customer::query()->latest('id')->firstOrFail());
    }

    public function test_a_prospective_customer_is_placed_and_takes_a_port_of_the_chosen_odp(): void
    {
        $this->get(route('customers.create'))->assertOk()->assertSeeText('Lokasi & ODP')->assertSee('data-gis-picker', false);

        $this->post(route('customers.store'), $this->located())->assertRedirect()->assertSessionHasNoErrors();

        $customer = $this->newest();
        $map = $this->mapOf($customer->id);
        $this->assertSame(['pending', $this->near->id], [$customer->status, (int) $map->odp_id]);
        $this->assertEqualsWithDelta(self::LAT, (float) $map->lat, 1e-7);
        $this->assertEqualsWithDelta(self::LNG, (float) $map->lng, 1e-7);
        $this->assertSame($this->near->id, $this->lastAudit('created', (new CustomerMap)->getMorphClass())['new']['odp_id'] ?? null);

        $this->get(route('customers.show', $customer))->assertSeeText('ODP-A · 111 m')->assertSeeText('Lihat di peta');
        $this->get(route('customers.edit', $customer))->assertOk()
            ->assertSeeTextInOrder(['ODP-A', 'Saat ini', '2 dari 2 port kosong'])
            ->assertSee('id="odp-'.$this->near->id.'" checked', false);
    }

    public function test_a_full_or_distant_odp_is_refused_and_nothing_is_saved(): void
    {
        $this->post(route('customers.store'), $this->located(['odp_id' => $this->full->id]))
            ->assertSessionHasErrors(['odp_id' => 'ODP ini sudah penuh atau lebih dari 500 m dari lokasi. Pilih ODP lain dari daftar.']);

        $far = $this->odp('ODP-JAUH', -6.9300, 107.6098);
        $this->post(route('customers.store'), $this->located(['odp_id' => $far->id]))->assertSessionHasErrors('odp_id');
        $this->post(route('customers.store'), $this->located(['latitude' => '', 'longitude' => '']))
            ->assertSessionHasErrors(['odp_id' => 'Tentukan lokasi pemasangan sebelum memilih ODP.']);
        $this->post(route('customers.store'), $this->located(['latitude' => '-6.9', 'longitude' => '']))
            ->assertSessionHasErrors(['longitude' => 'Isi latitude dan longitude, atau kosongkan keduanya.']);

        $this->assertSame(1, DB::table('customers')->where('tenant_id', $this->tenant->id)->count(), 'Hanya pelanggan fixture ODP-C.');
    }

    public function test_the_last_port_cannot_be_taken_twice(): void
    {
        $first = $this->connect(null, 'pending');
        $second = $this->connect(null, 'pending');
        $locations = fn () => app(CustomerLocations::class);

        app(TenantContext::class)->run($this->tenant->id, function () use ($locations, $first, $second): void {
            $locations()->assign($first->id, self::LAT, self::LNG, $this->near->id);
            $locations()->assign($second->id, self::LAT, self::LNG, $this->near->id);

            $this->expectException(OdpUnavailableException::class);
            $locations()->assign($this->connect(null, 'pending')->id, self::LAT, self::LNG, $this->near->id);
        });
    }

    public function test_editing_keeps_the_current_odp_moves_or_clears_the_location(): void
    {
        $customer = $this->connect($this->full, 'active', attributes: ['name' => 'Rina']);
        DB::table('odps')->where('id', $this->full->id)->update(['total_ports' => 2]);
        $this->connect($this->full);
        Setting::factory()->create(['tenant_id' => $this->tenant->id, 'group' => 'gis', 'key' => 'search_radius_m', 'value' => '50']);

        $form = $this->customerForm(['name' => 'Rina', 'location_section' => '1', 'latitude' => '-6.9148', 'longitude' => '107.6099', 'odp_id' => $this->full->id]);
        $this->put(route('customers.update', $customer), $form)->assertRedirect()->assertSessionHasNoErrors();
        $map = $this->mapOf($customer->id);
        $this->assertSame($this->full->id, (int) $map->odp_id, 'ODP penuh dan di luar radius baru tetap boleh dipertahankan.');
        $this->assertEqualsWithDelta(-6.9148, (float) $map->lat, 1e-7);

        $this->put(route('customers.update', $customer), [...$form, 'odp_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->mapOf($customer->id)->odp_id, 'Lokasi tetap, ODP dilepas.');

        $this->put(route('customers.update', $customer), $this->customerForm(['name' => 'Rina']))->assertSessionHasNoErrors();
        $this->assertNotNull($this->mapOf($customer->id), 'Form tanpa bagian lokasi tidak mengubah lokasi.');

        $this->put(route('customers.update', $customer), [...$form, 'latitude' => '', 'longitude' => '', 'odp_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->mapOf($customer->id));
        $this->get(route('customers.show', $customer))->assertSeeText('Belum dipetakan');
    }
}
