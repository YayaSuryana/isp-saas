<?php

namespace Tests\Feature\Device;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Device\Integrations\AcsTaskStatus;
use App\Modules\Device\Models\AcsDevice;
use App\Modules\Device\Services\OntActions;
use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Core\CoreScreenTestCase;
use Tests\Feature\Integrations\GenieAcs\GenieAcsTestPaths;
use Tests\Feature\Integrations\GenieAcs\UsesFakeGenieAcsNbi;

/**
 * Wi-Fi change and reboot through GenieACS land in audit_logs, without the
 * Wi-Fi password.
 */
class OntActionsTest extends CoreScreenTestCase
{
    use UsesFakeGenieAcsNbi;

    private AcsDevice $online;

    private AcsDevice $offline;

    protected function setUp(): void
    {
        parent::setUp();

        config(['integrations.acs.driver' => 'genieacs']);
        $this->nbi = $this->installNbi();
        $this->nbi
            ->addDevice('ZTE-ONLINE', 'ZTE', 'F670L', 'Z1')
            ->addDevice('HW-OFFLINE', 'Huawei', 'HG8245H5', 'H1', lastInform: '-1 day', reachable: false);
        $this->online = AcsDevice::factory()->create(['tenant_id' => $this->tenant->id, 'genieacs_id' => 'ZTE-ONLINE']);
        $this->offline = AcsDevice::factory()->create(['tenant_id' => $this->tenant->id, 'genieacs_id' => 'HW-OFFLINE']);
    }

    private function actions(): OntActions
    {
        return app(OntActions::class);
    }

    private function inTenant(callable $callback): mixed
    {
        return app(TenantContext::class)->run($this->tenant->id, $callback(...));
    }

    public function test_wifi_change_is_applied_and_audited_without_the_password(): void
    {
        $user = $this->userWithRole(SystemRole::Helpdesk);
        $this->actingAs($user);

        $task = $this->inTenant(fn () => $this->actions()->setWifi($this->online->id, 'Rumah-Budi', 'rahasia-baru-1'));

        $this->assertSame(AcsTaskStatus::Done, $task->status);
        $this->assertSame('Rumah-Budi', $this->nbi->value('ZTE-ONLINE', GenieAcsTestPaths::SSID));

        $log = DB::table('audit_logs')->where('action', OntActions::WIFI_CHANGED)->sole();
        $this->assertSame([$this->tenant->id, $user->id, $this->online->id, $this->online->getMorphClass()], [$log->tenant_id, $log->user_id, $log->auditable_id, $log->auditable_type]);
        $expected = ['genieacs_id' => 'ZTE-ONLINE', 'ssid' => 'Rumah-Budi', 'task_id' => $task->id, 'task_status' => 'done', 'wifi_password_changed' => true];
        $values = json_decode($log->new_values, true);
        ksort($values);
        $this->assertSame($expected, $values);
        $this->assertSame(0, DB::table('audit_logs')->where('new_values', 'like', '%rahasia-baru-1%')->count());
    }

    public function test_reboot_of_an_offline_device_is_queued_and_audited(): void
    {
        $task = $this->inTenant(fn () => $this->actions()->reboot($this->offline->id));

        $this->assertSame(AcsTaskStatus::Queued, $task->status);
        $log = DB::table('audit_logs')->where('action', OntActions::REBOOTED)->sole();
        $this->assertSame('queued', json_decode($log->new_values, true)['task_status']);
        $this->assertSame('reboot', end($this->nbi->tasks)['task']['name']);
    }

    public function test_failed_actions_are_not_audited(): void
    {
        $this->nbi->failWith('cURL error 7: Failed to connect to genieacs.test port 7557');

        $this->assertThrows(fn () => $this->inTenant(fn () => $this->actions()->reboot($this->online->id)), ConnectionFailedException::class);
        $this->assertSame(0, DB::table('audit_logs')->whereIn('action', [OntActions::REBOOTED, OntActions::WIFI_CHANGED])->count());
    }

    public function test_devices_of_another_tenant_are_not_found(): void
    {
        $foreign = AcsDevice::factory()->create(['genieacs_id' => 'ZTE-FOREIGN']);

        $this->assertThrows(fn () => $this->inTenant(fn () => $this->actions()->reboot($foreign->id)), ModelNotFoundException::class);
        $this->assertSame([], $this->nbi->tasks);
    }
}
