<?php

namespace Tests\Feature\Integrations\GenieAcs;

use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\GenieAcsDriver;
use Tests\Feature\Integrations\Contracts\AcsDriverContract;

/**
 * The real GenieACS driver against the in-memory NBI (decision ACS-E), run
 * on every php artisan test.
 */
class GenieAcsDriverContractTest extends AcsDriverContract
{
    use UsesFakeGenieAcsNbi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->nbi = $this->installNbi();
        $this->nbi
            ->addDevice('ZTEG-F670L-ZTEG00000001', 'ZTE', 'F670L', 'ZTEG00000001', [GenieAcsTestPaths::SSID => 'Rumah-01'])
            ->addDevice('00E0FC-HG8245H5-48575443A1', 'Huawei Technologies Co., Ltd', 'HG8245H5', '48575443A1', lastInform: '-2 hours', reachable: false);
    }

    protected function driver(): AcsDriver
    {
        return app(GenieAcsDriver::class);
    }

    protected function onlineDeviceId(): string
    {
        return 'ZTEG-F670L-ZTEG00000001';
    }

    protected function offlineDeviceId(): string
    {
        return '00E0FC-HG8245H5-48575443A1';
    }
}
