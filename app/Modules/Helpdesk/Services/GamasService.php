<?php

namespace App\Modules\Helpdesk\Services;

use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Core\Services\AuditTrail;
use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Helpdesk\Jobs\PrepareGamasBroadcast;
use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\NotificationBroadcast;
use App\Modules\Helpdesk\Models\NotificationLog;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Mass outages per area (KAK Modul 7, Tabel 4b "Penanganan gangguan
 * massal"; decisions GMS-A to GMS-D).
 *
 * - declare(): the outage, and when asked a notice to every customer of the
 *   area with an active service. The recipient list is built in a job, so
 *   the web request stays short.
 * - resolve(): stops a notice still being sent, closes the linked tickets,
 *   and sends the recovery notice to the customers who got the outage
 *   notice.
 */
class GamasService
{
    public const ACTIVE = 'active';

    public const RESOLVED = 'resolved';

    /** A broadcast still preparing after this long lost its job. */
    public const PREPARE_TIMEOUT_SECONDS = 300;

    public function __construct(
        private BroadcastService $broadcasts,
        private CustomerDirectory $customers,
        private LocationDirectory $locations,
        private TenantDirectory $tenants,
        private TicketService $tickets,
        private AuditTrail $audit,
        private TenantContext $tenantContext,
    ) {}

    /**
     * Runs in the tenant.
     *
     * @param  array{area_id: int, title: string, description: ?string, start_time: DateTimeInterface, estimated_resolve_time: ?DateTimeInterface}  $data
     */
    public function declare(array $data, bool $notify, int $userId): Gamas
    {
        return DB::transaction(function () use ($data, $notify, $userId): Gamas {
            $gamas = Gamas::query()->create([...$data, 'tenant_id' => $this->tenantContext->id(), 'status' => self::ACTIVE]);
            $this->audit->created($gamas);

            if ($notify) {
                $this->queueBroadcast($gamas, BroadcastKind::GamasDown, $userId);
            }

            return $gamas;
        });
    }

    /**
     * Runs in the tenant.
     *
     * @return array{cancelled: bool, tickets: int, notified: bool}
     */
    public function resolve(Gamas $gamas, bool $notify, int $userId): array
    {
        return DB::transaction(function () use ($gamas, $notify, $userId): array {
            $locked = Gamas::query()->lockForUpdate()->findOrFail($gamas->id);

            if ($locked->status !== self::ACTIVE) {
                return ['cancelled' => false, 'tickets' => 0, 'notified' => false];
            }

            $cancelled = false;

            foreach ($this->broadcastsOf($locked, BroadcastKind::GamasDown) as $broadcast) {
                $cancelled = $this->broadcasts->cancel($broadcast, $userId) || $cancelled;
            }

            $this->audit->saveChanges($locked, ['status' => self::RESOLVED, 'resolved_at' => now()]);
            $tickets = $this->tickets->resolveForGamas($locked, $userId);
            $notified = $notify && $this->hasOutageRecipients($locked);

            if ($notified) {
                $this->queueBroadcast($locked, BroadcastKind::GamasRecovered, $userId);
            }

            $gamas->refresh();

            return ['cancelled' => $cancelled, 'tickets' => $tickets, 'notified' => $notified];
        });
    }

    /**
     * Lists the recipients and starts sending (PrepareGamasBroadcast).
     * Idempotent: recipients already listed are kept.
     */
    public function prepare(int $tenantId, int $broadcastId): void
    {
        $broadcast = $this->tenantContext->run($tenantId, function () use ($tenantId, $broadcastId): ?NotificationBroadcast {
            $broadcast = NotificationBroadcast::query()->find($broadcastId);

            if ($broadcast === null || $broadcast->status !== BroadcastStatus::Preparing) {
                return null;
            }

            $gamas = Gamas::query()->findOrFail($broadcast->gamas_id);
            $this->broadcasts->addRecipients($broadcast, $this->recipients($tenantId, $gamas, $broadcast->kind));

            return $broadcast;
        });

        if ($broadcast !== null) {
            $this->broadcasts->begin($broadcast);
        }
    }

    /**
     * Watchdog: prepares again what lost its job. All tenants.
     */
    public function resumePreparing(DateTimeInterface $now): int
    {
        $stalled = DB::table('notification_broadcasts')
            ->where('status', BroadcastStatus::Preparing->value)
            ->whereNotNull('gamas_id')
            ->where('created_at', '<', CarbonImmutable::instance($now)->subSeconds(self::PREPARE_TIMEOUT_SECONDS))
            ->get(['id', 'tenant_id']);

        foreach ($stalled as $broadcast) {
            PrepareGamasBroadcast::dispatch((int) $broadcast->tenant_id, (int) $broadcast->id);
        }

        return $stalled->count();
    }

    /**
     * Runs in the tenant.
     *
     * @return list<NotificationBroadcast>
     */
    public function broadcastsOf(Gamas $gamas, ?BroadcastKind $kind = null): array
    {
        return NotificationBroadcast::query()->where('gamas_id', $gamas->id)
            ->when($kind !== null, fn ($query) => $query->where('kind', $kind->value))
            ->orderBy('id')->get()->all();
    }

    /**
     * Active GAMAS of the customer's area, for linking a ticket.
     *
     * @return array<int, string> id => title
     */
    public function activeForCustomer(int $customerId): array
    {
        $areaId = $this->customers->locationOf($customerId)['areaId'] ?? null;

        return $areaId === null ? [] : Gamas::query()->where('area_id', $areaId)->where('status', self::ACTIVE)->orderByDesc('id')->pluck('title', 'id')->all();
    }

    public function affectedCount(int $areaId): int
    {
        return $this->customers->countReachableInArea($areaId);
    }

    private function queueBroadcast(Gamas $gamas, BroadcastKind $kind, int $userId): void
    {
        $broadcast = $this->broadcasts->create($gamas->tenant_id, $kind, $gamas->id, $userId);
        PrepareGamasBroadcast::dispatch($gamas->tenant_id, $broadcast->id);
    }

    private function hasOutageRecipients(Gamas $gamas): bool
    {
        return NotificationLog::query()->where('gamas_id', $gamas->id)->where('template', BroadcastKind::GamasDown->value)
            ->where('status', DeliveryStatus::Sent->value)->exists();
    }

    /**
     * @return iterable<NotificationRecipient>
     */
    private function recipients(int $tenantId, Gamas $gamas, BroadcastKind $kind): iterable
    {
        $timezone = BillingSettings::forTenant($tenantId)->timezone;
        $time = fn (?DateTimeInterface $at): string => $at === null ? 'belum diketahui' : CarbonImmutable::instance($at)->setTimezone($timezone)->locale('id')->translatedFormat('j M Y H:i T');
        $tenant = $this->tenants->name($tenantId) ?? 'ISP';
        $area = $this->locations->areaName($gamas->area_id) ?? 'Anda';

        if ($kind === BroadcastKind::GamasRecovered) {
            $outage = NotificationLog::query()->where('gamas_id', $gamas->id)->where('template', BroadcastKind::GamasDown->value)
                ->where('status', DeliveryStatus::Sent->value)->orderBy('id')->cursor();

            foreach ($outage as $log) {
                yield new NotificationRecipient(
                    "gamas:{$gamas->id}:recovered:{$log->customer_id}",
                    $log->payload['recipient'] ?? null,
                    implode("\n", [
                        "Layanan pulih - {$tenant}",
                        "Gangguan di area {$area} sudah diatasi pukul {$time($gamas->resolved_at)}.",
                        'Bila internet Anda masih bermasalah, matikan modem 30 detik lalu nyalakan kembali, atau balas pesan ini.',
                        'Terima kasih atas kesabaran Anda.',
                    ]),
                    $log->customer_id,
                );
            }

            return;
        }

        foreach ($this->customers->reachableInArea($gamas->area_id) as $customer) {
            yield new NotificationRecipient(
                "gamas:{$gamas->id}:down:{$customer['id']}",
                $customer['phone'],
                implode("\n", array_filter([
                    "Pemberitahuan gangguan - {$tenant}",
                    "Halo {$customer['name']}, layanan internet di area {$area} sedang terganggu sejak {$time($gamas->start_time)}.",
                    $gamas->title.($gamas->description ? ': '.$gamas->description : ''),
                    "Perkiraan pulih: {$time($gamas->estimated_resolve_time)}.",
                    'Tim kami sedang menanganinya; Anda tidak perlu melapor lagi. Mohon maaf atas ketidaknyamanannya.',
                ])),
                $customer['id'],
            );
        }
    }
}
