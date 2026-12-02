<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Jobs\IsolateService;
use App\Modules\Billing\Jobs\RestoreService;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\IsolationRun;
use App\Modules\Billing\Models\ServiceIsolation;
use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Customer\Services\CustomerStatus;
use App\Modules\Customer\Services\InternetServiceDirectory;
use App\Modules\Customer\Services\InternetServiceStatus;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Auto-isolation and restoration (KAK Modul 6, decisions ISO-B to ISO-G).
 *
 * - Overdue: an unpaid invoice whose due date plus isolation_grace_days is
 *   before today, in the tenant's billing time zone.
 * - The daily run (after isolation_time, once per local date) queues one
 *   IsolateService per active service with an overdue invoice, and one
 *   RestoreService per system isolation with nothing overdue any more, so a
 *   lost job is made good the next day.
 * - InvoicePaid queues RestoreService. Only isolations made here are
 *   restored; a manual isolation stays until staff restore it.
 * - Jobs check the state again under a per-service advisory lock, so a
 *   retry, a second run, or a payment racing the run changes nothing twice.
 *   Status, audit trail, and service_isolations change in one transaction;
 *   RADIUS and the session follow through InternetServiceChanged.
 */
class IsolirService
{
    public function __construct(
        private InternetServiceDirectory $services,
        private InternetServiceStatus $status,
        private TenantContext $tenantContext,
        private TenantDirectory $tenants,
    ) {}

    /**
     * Starts today's run of every tenant (or the given ones) whose isolation
     * time has come and that has not run today. $force ignores both.
     *
     * @param  list<int>|null  $tenantIds
     * @return array<int, array{isolations: int, restorations: int}> tenant id => jobs queued, for tenants that ran
     */
    public function runDue(DateTimeInterface $now, ?array $tenantIds = null, bool $force = false): array
    {
        $result = [];

        foreach ($tenantIds ?? $this->tenants->ids() as $tenantId) {
            $settings = BillingSettings::forTenant($tenantId);
            $local = CarbonImmutable::instance($now)->setTimezone($settings->timezone);

            if (! $force && $local->format('H:i') < $settings->isolationTime) {
                continue;
            }

            $counts = $this->tenantContext->run($tenantId, fn (): ?array => DB::transaction(function () use ($tenantId, $local, $force): ?array {
                $claimed = DB::table('isolation_runs')->insertOrIgnore([
                    'tenant_id' => $tenantId, 'run_date' => $local->toDateString(), 'created_at' => now(), 'updated_at' => now(),
                ]) === 1;

                if (! $claimed && ! $force) {
                    return null;
                }

                $counts = $this->queueTenant($tenantId, $local->startOfDay());
                IsolationRun::query()->where('run_date', $local->toDateString())->update([
                    'isolations_queued' => DB::raw('isolations_queued + '.$counts['isolations']),
                    'restorations_queued' => DB::raw('restorations_queued + '.$counts['restorations']),
                ]);

                return $counts;
            }));

            if ($counts !== null) {
                $result[$tenantId] = $counts;
            }
        }

        return $result;
    }

    /**
     * Runs in the tenant.
     *
     * @return array{isolations: int, restorations: int}
     */
    public function queueTenant(int $tenantId, CarbonImmutable $today): array
    {
        $overdue = $this->overdueServiceIds(BillingSettings::forTenant($tenantId), $today);
        $statuses = $this->services->statuses($overdue);
        $counts = ['isolations' => 0, 'restorations' => 0];

        foreach ($overdue as $serviceId) {
            if (($statuses[$serviceId] ?? null) === CustomerStatus::Active) {
                IsolateService::dispatch($tenantId, $serviceId);
                $counts['isolations']++;
            }
        }

        $open = ServiceIsolation::query()->open()->whereNotIn('internet_service_id', $overdue)->pluck('internet_service_id');

        foreach ($open as $serviceId) {
            RestoreService::dispatch($tenantId, $serviceId, ServiceIsolation::RECONCILED);
            $counts['restorations']++;
        }

        return $counts;
    }

    /**
     * Isolates the service when it is active and still has an overdue
     * invoice (IsolateService).
     *
     * @return bool true when it was isolated now
     */
    public function isolate(int $tenantId, int $serviceId, DateTimeInterface $now): bool
    {
        $settings = BillingSettings::forTenant($tenantId);
        $today = CarbonImmutable::instance($now)->setTimezone($settings->timezone)->startOfDay();

        return $this->tenantContext->run($tenantId, fn (): bool => DB::transaction(function () use ($serviceId, $settings, $today): bool {
            $this->lock($serviceId);

            $invoices = $this->overdueInvoices($serviceId, $settings, $today);

            if ($invoices === [] || $this->status->current($serviceId) !== CustomerStatus::Active) {
                return false;
            }

            ServiceIsolation::query()->open()->where('internet_service_id', $serviceId)
                ->update(['restored_at' => now(), 'restore_reason' => ServiceIsolation::MANUAL]);

            ServiceIsolation::query()->create([
                'tenant_id' => $this->tenantContext->id(),
                'internet_service_id' => $serviceId,
                'customer_id' => Invoice::query()->whereKey(array_key_first($invoices))->value('customer_id'),
                'invoice_ids' => array_keys($invoices),
                'isolated_at' => now(),
            ]);

            return $this->status->isolate($serviceId, 'Isolir otomatis: tagihan '.implode(', ', $invoices).' lewat jatuh tempo dan masa tenggang');
        }));
    }

    /**
     * Restores a service isolated here once nothing is overdue
     * (RestoreService). Closes the isolation when staff already restored
     * or terminated the service.
     *
     * @return bool true when it was restored now
     */
    public function restore(int $tenantId, int $serviceId, string $reason, DateTimeInterface $now): bool
    {
        $settings = BillingSettings::forTenant($tenantId);
        $today = CarbonImmutable::instance($now)->setTimezone($settings->timezone)->startOfDay();

        return $this->tenantContext->run($tenantId, fn (): bool => DB::transaction(function () use ($serviceId, $reason, $settings, $today): bool {
            $this->lock($serviceId);

            $isolation = ServiceIsolation::query()->open()->where('internet_service_id', $serviceId)->first();

            if ($isolation === null || $this->overdueInvoices($serviceId, $settings, $today) !== []) {
                return false;
            }

            $isolated = $this->status->current($serviceId) === CustomerStatus::Isolated;
            $isolation->update(['restored_at' => now(), 'restore_reason' => $isolated ? $reason : ServiceIsolation::MANUAL]);

            if (! $isolated) {
                return false;
            }

            return $this->status->restore($serviceId, $reason === ServiceIsolation::PAID
                ? 'Buka isolir otomatis: tagihan yang lewat jatuh tempo sudah lunas'
                : 'Buka isolir otomatis: tidak ada lagi tagihan yang lewat jatuh tempo');
        }));
    }

    /**
     * Today's auto-isolation figures of the current tenant, for System Status.
     *
     * zone: abbreviation of the billing time zone, e.g. WIB.
     *
     * @return array{time: string, graceDays: int, zone: string, ranToday: bool, isolationsQueued: int, restorationsQueued: int, isolatedToday: int, restoredToday: int, isolatedNow: int}
     */
    public function summary(int $tenantId, DateTimeInterface $now): array
    {
        $settings = BillingSettings::forTenant($tenantId);
        $local = CarbonImmutable::instance($now)->setTimezone($settings->timezone);
        $dayStarts = $local->startOfDay()->utc();
        $dayEnds = $local->endOfDay()->utc();
        $run = IsolationRun::query()->where('run_date', $local->toDateString())->first();

        return [
            'time' => $settings->isolationTime,
            'graceDays' => $settings->isolationGraceDays,
            'zone' => $local->format('T'),
            'ranToday' => $run !== null,
            'isolationsQueued' => $run->isolations_queued ?? 0,
            'restorationsQueued' => $run->restorations_queued ?? 0,
            'isolatedToday' => ServiceIsolation::query()->whereBetween('isolated_at', [$dayStarts, $dayEnds])->count(),
            'restoredToday' => ServiceIsolation::query()->whereBetween('restored_at', [$dayStarts, $dayEnds])->whereIn('restore_reason', [ServiceIsolation::PAID, ServiceIsolation::RECONCILED])->count(),
            'isolatedNow' => ServiceIsolation::query()->open()->count(),
        ];
    }

    /**
     * Runs in the tenant.
     *
     * @return list<int>
     */
    private function overdueServiceIds(BillingSettings $settings, CarbonImmutable $today): array
    {
        return Invoice::query()
            ->where('status', InvoiceStatus::Unpaid->value)
            ->where('due_date', '<', self::overdueIfDueBefore($settings, $today))
            ->distinct()
            ->orderBy('internet_service_id')
            ->pluck('internet_service_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @return array<int, string> invoice id => number
     */
    private function overdueInvoices(int $serviceId, BillingSettings $settings, CarbonImmutable $today): array
    {
        return Invoice::query()
            ->where('internet_service_id', $serviceId)
            ->where('status', InvoiceStatus::Unpaid->value)
            ->where('due_date', '<', self::overdueIfDueBefore($settings, $today))
            ->orderBy('due_date')
            ->pluck('invoice_number', 'id')
            ->all();
    }

    /**
     * Unpaid invoices due before the returned date are overdue: due on the
     * 10th with 3 grace days → overdue from the 14th.
     */
    private static function overdueIfDueBefore(BillingSettings $settings, CarbonImmutable $today): string
    {
        return $today->subDays($settings->isolationGraceDays)->toDateString();
    }

    private function lock(int $serviceId): void
    {
        DB::select('select pg_advisory_xact_lock(hashtext(?))', ["isolation:{$serviceId}"]);
    }
}
