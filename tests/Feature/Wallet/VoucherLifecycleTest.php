<?php

namespace Tests\Feature\Wallet;

use App\Modules\Wallet\Services\VoucherBatchService;
use App\Modules\Wallet\Services\VoucherLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * unused → used at first login → expired after validity_minutes from that
 * login (decision VCR-A).
 */
class VoucherLifecycleTest extends VoucherTestCase
{
    use RefreshDatabase;

    /**
     * @return list<string>
     */
    private function vouchers(int $qty): array
    {
        $this->createReseller('100000');
        $batch = $this->asTenant(fn () => app(VoucherBatchService::class)->generate($this->reseller->id, $this->profile->id, $qty, 'req-siklus'));

        return DB::table('vouchers')->where('batch_id', $batch->batchId)->orderBy('id')->pluck('username')->all();
    }

    private function voucherStatus(string $username): string
    {
        return (string) DB::table('vouchers')->where('username', $username)->value('status');
    }

    public function test_first_login_marks_used_once(): void
    {
        [$username] = $this->vouchers(1);
        $lifecycle = app(VoucherLifecycle::class);

        $this->assertTrue($lifecycle->markUsed($username, now()->subMinutes(5)));
        $this->assertFalse($lifecycle->markUsed($username, now()));
        $this->assertFalse($lifecycle->markUsed('vtidakada', now()));

        $this->assertSame('used', $this->voucherStatus($username));
        $this->assertSame(now()->subMinutes(5)->format('Y-m-d H:i'), Carbon::parse(DB::table('vouchers')->where('username', $username)->value('used_at'))->format('Y-m-d H:i'));
    }

    public function test_used_voucher_expires_after_validity_from_first_use(): void
    {
        [$expired, $stillValid, $unused] = $this->vouchers(3);
        $lifecycle = app(VoucherLifecycle::class);
        $lifecycle->markUsed($expired, now()->subMinutes(1440));
        $lifecycle->markUsed($stillValid, now()->subMinutes(1439));
        DB::table('vouchers')->where('username', $unused)->update(['created_at' => now()->subYear()]);

        $this->artisan('vouchers:expire')->expectsOutput('1 voucher kedaluwarsa.')->assertExitCode(0);

        $this->assertSame('expired', $this->voucherStatus($expired));
        $this->assertSame('used', $this->voucherStatus($stillValid));
        $this->assertSame('unused', $this->voucherStatus($unused));
    }
}
