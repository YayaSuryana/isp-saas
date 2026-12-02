<?php

namespace Tests\Feature\Integrations\Real;

use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\GenieAcsDriver;
use Tests\Feature\Integrations\Contracts\AcsDriverContract;

/**
 * The same contract against a real GenieACS (docs/integrasi.md). Skipped
 * unless ACS_TEST_URL is set, together with the ids of an online device
 * (answers connection requests) and an offline one. The online device's
 * SSID and password are changed and it is rebooted: use a lab ONT, never a
 * customer's.
 */
class GenieAcsLiveContractTest extends AcsDriverContract
{
    protected function setUp(): void
    {
        parent::setUp();

        $url = (string) env('ACS_TEST_URL', '');
        if ($url === '') {
            $this->markTestSkipped('ACS_TEST_URL kosong: tes GenieACS nyata dilewati.');
        }
        if ((string) env('ACS_TEST_ONLINE_DEVICE', '') === '' || (string) env('ACS_TEST_OFFLINE_DEVICE', '') === '') {
            $this->markTestSkipped('ACS_TEST_ONLINE_DEVICE dan ACS_TEST_OFFLINE_DEVICE wajib diisi bersama ACS_TEST_URL.');
        }

        config(['integrations.acs.genieacs.url' => $url]);
    }

    protected function driver(): AcsDriver
    {
        return app(GenieAcsDriver::class);
    }

    protected function onlineDeviceId(): string
    {
        return (string) env('ACS_TEST_ONLINE_DEVICE');
    }

    protected function offlineDeviceId(): string
    {
        return (string) env('ACS_TEST_OFFLINE_DEVICE');
    }
}
