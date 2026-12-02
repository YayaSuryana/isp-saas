<?php

namespace Tests\Feature\Integrations\Fake;

use App\Modules\Device\Integrations\AcsDevice;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\FakeAcsDriver;
use Tests\Feature\Integrations\Contracts\AcsDriverContract;

class FakeAcsDriverContractTest extends AcsDriverContract
{
    private FakeAcsDriver $fake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fake = app(AcsDriver::class);
        $this->fake
            ->addDevice(new AcsDevice('ZTE-F670L-ZTEG00000001', 'ZTEG00000001', 'ZTE', 'F670L'), online: true, ssid: 'Rumah-01')
            ->addDevice(new AcsDevice('HWTC-HG8245H5-48575443A1', '48575443A1', 'Huawei', 'HG8245H5'), online: false);
    }

    protected function driver(): AcsDriver
    {
        return $this->fake;
    }

    protected function onlineDeviceId(): string
    {
        return 'ZTE-F670L-ZTEG00000001';
    }

    protected function offlineDeviceId(): string
    {
        return 'HWTC-HG8245H5-48575443A1';
    }
}
