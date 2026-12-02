<?php

namespace Tests\Feature\Network;

use App\Modules\Network\Services\RadiusProvisioner;
use App\Modules\Wallet\Services\VoucherBatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Wallet\VoucherTestCase;

/**
 * Vouchers in the FreeRADIUS tables (S3.4): provisioned when the batch
 * commits, removed when they expire; radacct sessions of vouchers get their
 * tenant (Q1) and mark the voucher used.
 */
class RadiusVoucherTest extends VoucherTestCase
{
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function batch(int $qty = 3): array
    {
        $this->createReseller('100000');
        $this->profile->update(['name' => '1 Hari', 'rate_limit' => '5M/5M', 'shared_users' => 2]);
        $result = $this->asTenant(fn () => app(VoucherBatchService::class)->generate($this->reseller->id, $this->profile->id, $qty, 'req-radius'));

        return DB::table('vouchers')->where('batch_id', $result->batchId)->orderBy('id')->pluck('username')->all();
    }

    public function test_batch_vouchers_can_log_in_with_their_hotspot_profile(): void
    {
        $usernames = $this->batch();
        $group = RadiusProvisioner::hotspotGroup($this->profile->tenant_id, $this->profile->id);

        foreach ($usernames as $username) {
            $password = DB::table('vouchers')->where('username', $username)->value('password');
            $this->assertSame(['Cleartext-Password' => $password], DB::table('radcheck')->where('username', $username)->pluck('value', 'attribute')->all());
            $this->assertSame($group, DB::table('radusergroup')->where('username', $username)->value('groupname'));
        }

        $this->assertSame(['Mikrotik-Group' => '1 Hari', 'Mikrotik-Rate-Limit' => '5M/5M'], DB::table('radgroupreply')->where('groupname', $group)->orderBy('attribute')->pluck('value', 'attribute')->all());
        $this->assertSame(['Simultaneous-Use' => '2'], DB::table('radgroupcheck')->where('groupname', $group)->pluck('value', 'attribute')->all());
    }

    public function test_expired_vouchers_are_removed(): void
    {
        [$expired, $valid] = $this->batch(2);
        DB::table('vouchers')->where('username', $expired)->update(['status' => 'used', 'used_at' => now()->subDays(2)]);

        $this->artisan('vouchers:expire')->assertExitCode(0);

        $this->assertSame(0, DB::table('radcheck')->where('username', $expired)->count());
        $this->assertSame(1, DB::table('radcheck')->where('username', $valid)->count());
    }

    public function test_voucher_sessions_get_the_tenant_and_mark_the_voucher_used(): void
    {
        [$username] = $this->batch(1);
        $start = now()->subMinutes(10)->startOfSecond();

        DB::table('radacct')->insert([
            'acctsessionid' => 'hs-1', 'acctuniqueid' => 'hs-uniq-1', 'username' => $username,
            'nasipaddress' => '10.20.1.1', 'acctstarttime' => $start,
        ]);
        DB::table('radpostauth')->insert(['username' => $username, 'pass' => '', 'reply' => 'Access-Accept', 'authdate' => now()]);

        $this->assertSame($this->profile->tenant_id, DB::table('radacct')->where('acctuniqueid', 'hs-uniq-1')->value('tenant_id'), 'Q1: trigger juga mencari di vouchers.');
        $this->assertSame($this->profile->tenant_id, DB::table('radpostauth')->where('username', $username)->value('tenant_id'));

        $this->artisan('radius:mark-vouchers-used')->expectsOutput('1 voucher ditandai dipakai.')->assertExitCode(0);
        $this->artisan('radius:mark-vouchers-used')->expectsOutput('0 voucher ditandai dipakai.');

        $voucher = DB::table('vouchers')->where('username', $username)->first();
        $this->assertSame('used', $voucher->status);
        $this->assertSame($start->format('Y-m-d H:i:s'), substr($voucher->used_at, 0, 19));
    }
}
