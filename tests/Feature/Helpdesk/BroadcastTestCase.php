<?php

namespace Tests\Feature\Helpdesk;

use App\Modules\Core\Models\Setting;
use App\Modules\Helpdesk\Integrations\FakeMessageDriver;
use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Customer\CustomerScreenTestCase;

/**
 * Broadcasts through the real queue path (database queue and queue:work)
 * with the clock moved, a plain FakeMessageDriver instance (the worker
 * forgets scoped instances), and helpers to add many customers fast.
 */
abstract class BroadcastTestCase extends CustomerScreenTestCase
{
    protected FakeMessageDriver $messages;

    private int $bulkSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        $this->messages = new FakeMessageDriver;
        $this->app->instance(MessageDriver::class, $this->messages);
        $this->at('2026-12-14 08:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    protected function at(string $wib): void
    {
        $now = CarbonImmutable::parse($wib, 'Asia/Jakarta')->utc();
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
    }

    protected function later(int $seconds): void
    {
        $now = CarbonImmutable::now()->addSeconds($seconds);
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
    }

    protected function work(): void
    {
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--queue' => 'default']);
    }

    /**
     * Runs the queue until it is empty, moving the clock to each delayed job.
     *
     * @return int jobs run
     */
    protected function drain(int $limit = 500): int
    {
        for ($run = 0; $run < $limit; $run++) {
            $next = DB::table('jobs')->min('available_at');

            if ($next === null) {
                return $run;
            }

            if ((int) $next > CarbonImmutable::now()->getTimestamp()) {
                $at = CarbonImmutable::createFromTimestamp((int) $next);
                Carbon::setTestNow($at);
                CarbonImmutable::setTestNow($at);
            }

            $this->work();
        }

        $this->fail('Antrean tidak habis.');
    }

    protected function helpdeskSetting(string $key, string $value): void
    {
        app(TenantContext::class)->run($this->tenant->id, fn () => Setting::query()->updateOrCreate(
            ['tenant_id' => $this->tenant->id, 'group' => 'helpdesk', 'key' => $key],
            ['value' => $value, 'type' => 'string'],
        ));
    }

    /**
     * Customers of area A with one active service each, inserted in bulk.
     *
     * @return list<int> customer ids
     */
    protected function customersInArea(int $count, ?int $areaId = null, string $status = 'active', ?callable $phone = null): array
    {
        $now = now();
        $ids = [];

        $first = $this->bulkSequence + 1;
        $this->bulkSequence += $count;

        foreach (array_chunk(range($first, $first + $count - 1), 500) as $chunk) {
            $rows = array_map(fn (int $i): array => [
                'tenant_id' => $this->tenant->id, 'branch_id' => $this->branchA->id, 'area_id' => $areaId ?? $this->areaA->id,
                'code' => 'CUST-B'.str_pad((string) $i, 5, '0', STR_PAD_LEFT), 'name' => "Pelanggan {$i}",
                'phone' => $phone !== null ? $phone($i) : '0812'.str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                'status' => $status, 'created_at' => $now, 'updated_at' => $now,
            ], $chunk);
            DB::table('customers')->insert($rows);
            $inserted = DB::table('customers')->whereIn('code', array_column($rows, 'code'))->orderBy('id')->pluck('id')->all();
            DB::table('internet_services')->insert(array_map(fn (int $customerId): array => [
                'tenant_id' => $this->tenant->id, 'code' => "SV-B{$customerId}", 'customer_id' => $customerId, 'router_id' => $this->router->id,
                'profile_id' => $this->profile->id, 'billing_package_id' => $this->package->id, 'service_type' => 'pppoe',
                'username' => "bulk{$customerId}", 'password' => 'rahasia123', 'billing_cycle' => 'monthly', 'status' => $status,
                'installed_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ], $inserted));
            $ids = [...$ids, ...array_map('intval', $inserted)];
        }

        return $ids;
    }
}
