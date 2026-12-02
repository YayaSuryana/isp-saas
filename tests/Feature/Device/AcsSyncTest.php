<?php

namespace Tests\Feature\Device;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Device\Jobs\SyncAcsDevices;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Customer\CustomerScreenTestCase;
use Tests\Feature\Integrations\GenieAcs\GenieAcsTestPaths;
use Tests\Feature\Integrations\GenieAcs\UsesFakeGenieAcsNbi;

/**
 * acs:sync and SyncAcsDevices with the GenieACS driver against the in-memory
 * NBI: devices are linked through the PPPoE username on the ONT (ACS-B).
 */
class AcsSyncTest extends CustomerScreenTestCase
{
    use UsesFakeGenieAcsNbi;

    private InternetService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config(['integrations.acs.driver' => 'genieacs']);
        $this->nbi = $this->installNbi();
        $this->service = $this->serviceFor('budi01');
    }

    private function serviceFor(string $username): InternetService
    {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $this->areaA->id]);

        return InternetService::factory()->create([
            'tenant_id' => $this->tenant->id, 'customer_id' => $customer->id, 'router_id' => $this->router->id,
            'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'username' => $username,
        ]);
    }

    public function test_stores_devices_whose_pppoe_username_matches_a_service(): void
    {
        $this->nbi
            ->addDevice('ZTEG-F670L-1', 'ZTE', 'F670L', 'ZTEG00000001', [
                GenieAcsTestPaths::PPPOE_USERNAME_1 => 'budi01',
                GenieAcsTestPaths::MAC_1 => 'AA-BB-CC-DD-EE-01',
                GenieAcsTestPaths::SOFTWARE_VERSION => 'V9.0.10P1N5',
            ], lastInform: '2026-12-02 03:04:05 UTC')
            ->addDevice('HW-UNKNOWN', 'Huawei', 'HG8245H5', 'H1', [GenieAcsTestPaths::PPPOE_USERNAME_1 => 'bukan-pelanggan'])
            ->addDevice('FH-NEW', 'FiberHome', 'AN5506', 'F1');

        $this->artisan('acs:sync')
            ->expectsOutput('3 perangkat di GenieACS: 1 disimpan, 1 username PPPoE tidak cocok dengan layanan, 1 tanpa username PPPoE.')
            ->assertSuccessful();

        $row = DB::table('acs_devices')->sole();
        $this->assertSame(
            ['ZTEG-F670L-1', $this->tenant->id, $this->service->customer_id, $this->service->id, 'ZTEG00000001', 'aa:bb:cc:dd:ee:01', 'ZTE', 'F670L', 'V9.0.10P1N5', '2026-12-02 03:04:05'],
            [$row->genieacs_id, $row->tenant_id, $row->customer_id, $row->internet_service_id, $row->serial_number, $row->mac_address, $row->vendor, $row->product_class, $row->software_version, $row->last_inform_at],
        );
    }

    public function test_a_second_run_updates_and_relinks_without_duplicates(): void
    {
        $other = $this->serviceFor('siti02');
        $this->nbi->addDevice('ZTEG-F670L-1', 'ZTE', 'F670L', 'ZTEG00000001', [GenieAcsTestPaths::PPPOE_USERNAME_1 => 'budi01', GenieAcsTestPaths::SOFTWARE_VERSION => 'V1']);
        $this->artisan('acs:sync')->assertSuccessful();

        $this->nbi->addDevice('ZTEG-F670L-1', 'ZTE', 'F670L', 'ZTEG00000001', [GenieAcsTestPaths::PPPOE_USERNAME_2 => 'siti02', GenieAcsTestPaths::SOFTWARE_VERSION => 'V2', GenieAcsTestPaths::MAC_1 => 'bukan-mac']);
        $result = app()->call([new SyncAcsDevices, 'handle']);

        $this->assertSame(['devices' => 1, 'stored' => 1, 'unmatched' => 0, 'withoutUsername' => 0], $result);
        $row = DB::table('acs_devices')->sole();
        $this->assertSame([$other->id, $other->customer_id, 'V2', null], [$row->internet_service_id, $row->customer_id, $row->software_version, $row->mac_address]);
    }

    public function test_unreachable_genieacs_fails_without_writing(): void
    {
        $this->nbi->failWith('cURL error 7: Failed to connect to genieacs.test port 7557');

        $this->artisan('acs:sync')->expectsOutput('GenieACS tidak bisa dihubungi saat membaca daftar perangkat.')->assertFailed();
        $this->assertSame(0, DB::table('acs_devices')->count());
    }

    public function test_sync_is_queued_every_ten_minutes(): void
    {
        $event = collect(app(Schedule::class)->events())->firstWhere('description', 'acs-sync');

        $this->assertNotNull($event);
        $this->assertSame('*/10 * * * *', $event->expression);
    }
}
