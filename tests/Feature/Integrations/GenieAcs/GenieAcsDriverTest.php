<?php

namespace Tests\Feature\Integrations\GenieAcs;

use App\Modules\Device\Integrations\AcsDevice;
use App\Modules\Device\Integrations\AcsTaskStatus;
use App\Modules\Device\Integrations\GenieAcsDriver;
use App\Modules\Device\Integrations\WifiSettings;
use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\IntegrationException;
use App\Shared\Integrations\RejectedException;
use App\Shared\Integrations\TimeoutException;
use Tests\TestCase;
use Throwable;

/**
 * GenieACS-specific behaviour beyond the contract: vendor parameter paths
 * from config (ACS-C), the online window (ACS-D), paging, error mapping,
 * retries, and keeping the Wi-Fi password out of errors.
 */
class GenieAcsDriverTest extends TestCase
{
    use UsesFakeGenieAcsNbi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->nbi = $this->installNbi();
    }

    private function driver(): GenieAcsDriver
    {
        return app(GenieAcsDriver::class);
    }

    public function test_lists_devices_with_vendor_label_and_parameters(): void
    {
        $this->nbi
            ->addDevice('ZTEG-F670L-1', 'ZTE', 'F670L', 'ZTEG00000001', [
                GenieAcsTestPaths::PPPOE_USERNAME_2 => 'budi01',
                GenieAcsTestPaths::MAC_1 => 'AA:BB:CC:DD:EE:01',
                GenieAcsTestPaths::SOFTWARE_VERSION => 'V9.0.10P1N5',
            ], lastInform: '2026-12-02 03:04:05 UTC')
            ->addDevice('FHTT-AN5506-1', 'FiberHome', 'AN5506-04-F', 'FHTT00000001')
            ->addDevice('NOKIA-G240-1', 'Nokia', 'G-240W-F', 'ALCL00000001', lastInform: null);

        $devices = collect($this->driver()->listDevices())->keyBy('id');

        $zte = $devices['ZTEG-F670L-1'];
        $this->assertInstanceOf(AcsDevice::class, $zte);
        $this->assertSame(['ZTEG00000001', 'ZTE', 'F670L', 'V9.0.10P1N5', 'AA:BB:CC:DD:EE:01', 'budi01'], [$zte->serialNumber, $zte->vendor, $zte->productClass, $zte->softwareVersion, $zte->macAddress, $zte->pppoeUsername]);
        $this->assertSame('2026-12-02T03:04:05+00:00', $zte->lastInformAt->format('c'));
        $this->assertSame('Fiberhome', $devices['FHTT-AN5506-1']->vendor);
        $this->assertNull($devices['FHTT-AN5506-1']->pppoeUsername);
        $this->assertSame('Nokia', $devices['NOKIA-G240-1']->vendor, 'Vendor di luar pemetaan disimpan apa adanya.');
        $this->assertNull($devices['NOKIA-G240-1']->lastInformAt);

        $query = $this->nbi->requests[0]['query'];
        $this->assertStringContainsString(GenieAcsTestPaths::PPPOE_USERNAME_2, $query['projection'], 'Hanya parameter yang dipetakan yang diminta.');
        $this->assertStringStartsWith('_id,_deviceId,_lastInform,', $query['projection']);
    }

    public function test_reads_every_page(): void
    {
        for ($i = 1; $i <= 501; $i++) {
            $this->nbi->addDevice(sprintf('DEV-%04d', $i), 'ZTE', 'F670L', "S{$i}");
        }

        $this->assertCount(501, $this->driver()->listDevices());
        $this->assertSame(['0', '500'], array_column(array_column($this->nbi->requests, 'query'), 'skip'));
    }

    public function test_set_wifi_writes_the_vendor_paths(): void
    {
        $this->nbi
            ->addDevice('ZTE-1', 'ZTE', 'F670L', 'Z1')
            ->addDevice('HW-1', 'Huawei Technologies Co., Ltd', 'HG8245H5', 'H1')
            ->addDevice('FH-1', 'FIBERHOME', 'AN5506', 'F1')
            ->addDevice('HW-2', 'HUAWEI', 'EG8145V5', 'H2', [GenieAcsTestPaths::ZTE_PASSWORD => 'lama-12345']);

        foreach (['ZTE-1' => GenieAcsTestPaths::ZTE_PASSWORD, 'HW-1' => GenieAcsTestPaths::HUAWEI_PASSWORD, 'FH-1' => GenieAcsTestPaths::FIBERHOME_PASSWORD, 'HW-2' => GenieAcsTestPaths::ZTE_PASSWORD] as $id => $passwordPath) {
            $this->driver()->setWifi($id, new WifiSettings("WiFi-{$id}", 'rahasia-123'));

            $this->assertSame("WiFi-{$id}", $this->nbi->value($id, GenieAcsTestPaths::SSID));
            $this->assertSame('rahasia-123', $this->nbi->value($id, $passwordPath), "{$id} memakai {$passwordPath}");
        }

        $task = end($this->nbi->tasks)['task'];
        $this->assertSame('setParameterValues', $task['name']);
        $this->assertSame('xsd:string', $task['parameterValues'][0][2]);
    }

    public function test_parameter_paths_come_from_config(): void
    {
        $custom = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.5.KeyPassphrase';
        config(['acs-parameters.vendors.zte.parameters.wifi_password' => [$custom]]);
        $this->nbi->addDevice('ZTE-1', 'ZTE', 'F670L', 'Z1');

        $this->driver()->setWifi('ZTE-1', new WifiSettings('Lab', 'rahasia-123'));

        $this->assertSame('rahasia-123', $this->nbi->value('ZTE-1', $custom));
    }

    public function test_online_window_and_uptime(): void
    {
        $this->nbi
            ->addDevice('RECENT', 'ZTE', 'F670L', 'R', [GenieAcsTestPaths::UPTIME => '86400'], lastInform: '-9 minutes')
            ->addDevice('STALE', 'ZTE', 'F670L', 'S', lastInform: '-11 minutes')
            ->addDevice('NEVER', 'ZTE', 'F670L', 'N', lastInform: null);

        $recent = $this->driver()->deviceStatus('RECENT');
        $this->assertTrue($recent->online);
        $this->assertSame(86400, $recent->uptimeSeconds);
        $this->assertFalse($this->driver()->deviceStatus('STALE')->online);
        $this->assertFalse($this->driver()->deviceStatus('NEVER')->online);

        config(['integrations.acs.genieacs.online_within_minutes' => 30]);
        $this->assertTrue($this->driver()->deviceStatus('STALE')->online);
    }

    public function test_reboot_asks_for_a_connection_request(): void
    {
        $this->nbi->addDevice('ZTE 1/2', 'ZTE', 'F670L', 'Z1');

        $task = $this->driver()->reboot('ZTE 1/2');

        $this->assertSame(AcsTaskStatus::Done, $task->status);
        $this->assertSame(24, strlen($task->id));
        $request = end($this->nbi->requests);
        $this->assertSame('/devices/ZTE%201%2F2/tasks', $request['path']);
        $this->assertSame(['timeout' => '10000', 'connection_request' => ''], $request['query']);
    }

    public function test_reads_are_retried_and_mapped_to_connection_failed(): void
    {
        $this->nbi->failWith('cURL error 7: Failed to connect to genieacs.test port 7557');

        $this->assertThrows(fn () => $this->driver()->listDevices(), ConnectionFailedException::class, 'GenieACS tidak bisa dihubungi saat membaca daftar perangkat.');
        $this->assertCount(3, $this->nbi->requests, 'Bacaan dicoba ulang 2 kali.');

        $this->nbi->failWith('cURL error 28: Connection timed out after 3001 milliseconds');
        $this->assertThrows(fn () => $this->driver()->deviceStatus('X'), ConnectionFailedException::class);
    }

    public function test_tasks_are_not_retried_and_a_late_answer_is_a_timeout(): void
    {
        $this->nbi->addDevice('ZTE-1', 'ZTE', 'F670L', 'Z1');
        $this->nbi->failWith('cURL error 28: Operation timed out after 20001 milliseconds with 0 bytes received');
        $before = count($this->nbi->requests);

        $this->assertThrows(fn () => $this->driver()->reboot('ZTE-1'), TimeoutException::class, 'GenieACS tidak menjawab dalam 20 detik saat me-reboot perangkat.');
        $this->assertCount($before + 1, $this->nbi->requests, 'Task tidak dikirim ulang.');
    }

    public function test_http_errors_are_mapped(): void
    {
        $this->nbi->answerWith(500);
        $this->assertThrows(fn () => $this->driver()->listDevices(), ConnectionFailedException::class, 'GenieACS menjawab 500 saat membaca daftar perangkat.');
        $this->assertThrows(fn () => $this->driver()->reboot('ZTE-1'), ConnectionFailedException::class);

        $this->nbi->answerWith(null);
        $this->assertThrows(fn () => $this->driver()->reboot('TIDAK-ADA'), RejectedException::class, 'Perangkat TIDAK-ADA tidak dikenal GenieACS.');
    }

    public function test_wifi_password_never_appears_in_errors(): void
    {
        $password = 'rhs-987-xyz'; // under 15 characters, so PHP would not shorten it in a trace
        $this->nbi->addDevice('ZTE-1', 'ZTE', 'F670L', 'Z1');

        foreach ([fn () => $this->nbi->answerWith(500), fn () => $this->nbi->answerWith(null)->failWith('cURL error 28: Operation timed out after 20001 milliseconds')] as $failure) {
            $failure();
            try {
                $this->driver()->setWifi('ZTE-1', new WifiSettings('Rumah', $password));
                $this->fail('Harus gagal.');
            } catch (IntegrationException $exception) {
                for ($error = $exception; $error instanceof Throwable; $error = $error->getPrevious()) {
                    $this->assertStringNotContainsString($password, $error->getMessage());
                    $this->assertStringNotContainsString($password, $error->getTraceAsString());
                }
            }
        }
    }
}
