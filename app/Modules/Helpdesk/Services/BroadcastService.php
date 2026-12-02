<?php

namespace App\Modules\Helpdesk\Services;

use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Modules\Helpdesk\Integrations\OutgoingMessage;
use App\Modules\Helpdesk\Jobs\SendBroadcastBatch;
use App\Modules\Helpdesk\Models\NotificationBroadcast;
use App\Modules\Helpdesk\Models\NotificationLog;
use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RejectedException;
use App\Shared\Integrations\TimeoutException;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Staged WhatsApp broadcasts (KAK Modul 7, decisions NTF-A to NTF-F): GAMAS
 * notices and payment reminders take the same path.
 *
 * - Every recipient is a notification_logs row with a dedup_key unique per
 *   tenant; a key used before is left out, so nobody gets a message twice.
 * - One SendBroadcastBatch job sends up to batch_size messages, then queues
 *   the next batch batch_delay + random(0..jitter) seconds later. Batches
 *   are chained, so the gap holds even when the worker was behind; a
 *   worker never sleeps.
 * - A row is claimed (pending → sending) in one UPDATE that also checks the
 *   broadcast is still sending, so a cancel stops it before the next message.
 * - Errors (docs/integrasi.md): could not connect → pending again until
 *   max_attempts; refused or invalid number → failed; timeout or crash while
 *   sending → uncertain, never sent again.
 * - resumeStalled() (every minute) restarts a broadcast whose next batch did
 *   not run and settles rows left in "sending" by a dead worker.
 */
class BroadcastService
{
    /** A batch later than this is considered lost. */
    public const STALL_SECONDS = 120;

    /** A row in "sending" longer than this belonged to a worker that died. */
    public const SENDING_TIMEOUT_SECONDS = 600;

    public function __construct(
        private MessageDriver $driver,
        private TenantContext $tenantContext,
    ) {}

    /**
     * A new broadcast waiting for its recipients, with the tenant's batch
     * settings at this moment. Runs in the tenant.
     */
    public function create(int $tenantId, BroadcastKind $kind, ?int $gamasId = null, ?int $createdBy = null): NotificationBroadcast
    {
        $settings = HelpdeskSettings::forTenant($tenantId);

        return NotificationBroadcast::query()->create([
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'gamas_id' => $gamasId,
            'status' => BroadcastStatus::Preparing,
            'batch_size' => $settings->batchSize,
            'batch_delay' => $settings->batchDelay,
            'jitter' => $settings->jitter,
            'max_attempts' => $settings->maxAttempts,
            'created_by' => $createdBy,
        ]);
    }

    /**
     * Adds recipients whose dedup key is new (idempotent). Runs in the tenant.
     *
     * @param  iterable<NotificationRecipient>  $recipients
     * @return int rows added
     */
    public function addRecipients(NotificationBroadcast $broadcast, iterable $recipients): int
    {
        $added = 0;
        $rows = [];
        $now = now();

        foreach ($recipients as $recipient) {
            $hasPhone = $recipient->phone !== null && trim($recipient->phone) !== '';
            $rows[] = [
                'tenant_id' => $broadcast->tenant_id,
                'customer_id' => $recipient->customerId,
                'gamas_id' => $broadcast->gamas_id,
                'invoice_id' => $recipient->invoiceId,
                'broadcast_id' => $broadcast->id,
                'dedup_key' => $recipient->dedupKey,
                'channel' => 'whatsapp',
                'template' => $broadcast->kind->value,
                'payload' => json_encode(['recipient' => $recipient->phone, 'body' => $recipient->body]),
                'status' => $hasPhone ? DeliveryStatus::Pending->value : DeliveryStatus::Skipped->value,
                'attempts' => 0,
                'error' => $hasPhone ? null : 'Pelanggan tidak punya nomor WhatsApp.',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($rows) === 500) {
                $added += DB::table('notification_logs')->insertOrIgnore($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            $added += DB::table('notification_logs')->insertOrIgnore($rows);
        }

        return $added;
    }

    /**
     * Starts sending: the first batch goes now. A broadcast with nobody to
     * send to is completed at once; a cancelled one stays cancelled.
     */
    public function begin(NotificationBroadcast $broadcast): void
    {
        $started = $this->tenantContext->run($broadcast->tenant_id, fn (): bool => DB::transaction(function () use ($broadcast): bool {
            $locked = NotificationBroadcast::query()->lockForUpdate()->findOrFail($broadcast->id);

            if ($locked->status !== BroadcastStatus::Preparing) {
                return false;
            }

            if (! $this->hasWork($locked)) {
                $locked->update(['status' => BroadcastStatus::Completed, 'started_at' => now(), 'finished_at' => now()]);

                return false;
            }

            $locked->update(['status' => BroadcastStatus::Sending, 'started_at' => now(), 'next_batch_at' => now()]);

            return true;
        }));

        if ($started) {
            SendBroadcastBatch::dispatch($broadcast->tenant_id, $broadcast->id, 1);
        }

        $broadcast->refresh();
    }

    /**
     * create + addRecipients + begin, for callers that already have the
     * list (payment reminders). Null when every recipient had been sent this
     * message before.
     *
     * @param  iterable<NotificationRecipient>  $recipients
     */
    public function start(int $tenantId, BroadcastKind $kind, iterable $recipients, ?int $createdBy = null): ?NotificationBroadcast
    {
        $broadcast = $this->tenantContext->run($tenantId, function () use ($tenantId, $kind, $recipients, $createdBy): ?NotificationBroadcast {
            return DB::transaction(function () use ($tenantId, $kind, $recipients, $createdBy): ?NotificationBroadcast {
                $broadcast = $this->create($tenantId, $kind, createdBy: $createdBy);

                if ($this->addRecipients($broadcast, $recipients) === 0) {
                    $broadcast->delete();

                    return null;
                }

                return $broadcast;
            });
        });

        if ($broadcast !== null) {
            $this->begin($broadcast);
        }

        return $broadcast;
    }

    /**
     * Sends batch $number of the broadcast (SendBroadcastBatch). A stale
     * number (the batch already ran) does nothing.
     */
    public function runBatch(int $tenantId, int $broadcastId, int $number): void
    {
        // Session lock: other workers skip; the same connection (a sync queue running the next batch inside this one) may enter.
        $lock = "broadcast:{$broadcastId}";

        if (! DB::selectOne('select pg_try_advisory_lock(hashtext(?)) as locked', [$lock])->locked) {
            return;
        }

        try {
            $this->sendBatch($tenantId, $broadcastId, $number);
        } finally {
            DB::select('select pg_advisory_unlock(hashtext(?))', [$lock]);
        }
    }

    private function sendBatch(int $tenantId, int $broadcastId, int $number): void
    {
        $this->tenantContext->run($tenantId, function () use ($broadcastId, $number): void {
            $broadcast = NotificationBroadcast::query()->find($broadcastId);

            if ($broadcast === null || $broadcast->status !== BroadcastStatus::Sending || $broadcast->batches_sent !== $number - 1) {
                return;
            }

            $ids = NotificationLog::query()
                ->where('broadcast_id', $broadcast->id)
                ->where('status', DeliveryStatus::Pending->value)
                ->orderBy('attempts')->orderBy('id')
                ->limit($broadcast->batch_size)
                ->pluck('id');

            foreach ($ids as $id) {
                $this->deliver($broadcast, (int) $id);
            }

            $this->afterBatch($broadcast, $number);
        });
    }

    /**
     * Stops the broadcast: no message is claimed after this; recipients not
     * reached yet become cancelled. Runs in the tenant.
     *
     * @return bool false when it had already finished
     */
    public function cancel(NotificationBroadcast $broadcast, ?int $userId): bool
    {
        return DB::transaction(function () use ($broadcast, $userId): bool {
            $locked = NotificationBroadcast::query()->lockForUpdate()->findOrFail($broadcast->id);

            if (! $locked->status->isRunning()) {
                return false;
            }

            $locked->update(['status' => BroadcastStatus::Cancelled, 'cancelled_at' => now(), 'cancelled_by' => $userId, 'finished_at' => now(), 'next_batch_at' => null]);
            NotificationLog::query()->where('broadcast_id', $locked->id)->where('status', DeliveryStatus::Pending->value)
                ->update(['status' => DeliveryStatus::Cancelled->value, 'updated_at' => now()]);
            $broadcast->refresh();

            return true;
        });
    }

    /**
     * Recipients per status and the expected end. Runs in the tenant.
     *
     * @return array{total: int, counts: array<string, int>, done: int, percent: int, eta: ?CarbonImmutable}
     */
    public function progress(NotificationBroadcast $broadcast): array
    {
        $counts = array_fill_keys(array_map(fn (DeliveryStatus $status): string => $status->value, DeliveryStatus::cases()), 0);

        foreach (NotificationLog::query()->where('broadcast_id', $broadcast->id)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') as $status => $total) {
            $counts[$status] = (int) $total;
        }

        $total = array_sum($counts);
        $waiting = $counts[DeliveryStatus::Pending->value] + $counts[DeliveryStatus::Sending->value];
        $eta = null;

        if ($broadcast->status === BroadcastStatus::Sending && $waiting > 0 && $broadcast->next_batch_at !== null) {
            $batchesLeft = (int) ceil($waiting / $broadcast->batch_size);
            $eta = CarbonImmutable::instance($broadcast->next_batch_at)->addSeconds(($batchesLeft - 1) * ($broadcast->batch_delay + intdiv($broadcast->jitter, 2)));
        }

        return [
            'total' => $total,
            'counts' => $counts,
            'done' => $total - $waiting,
            'percent' => $total === 0 ? 100 : (int) floor(($total - $waiting) * 100 / $total),
            'eta' => $eta,
        ];
    }

    /**
     * Watchdog (helpdesk:broadcasts-resume, every minute), all tenants.
     *
     * @return array{resumed: int, settled: int}
     */
    public function resumeStalled(DateTimeInterface $now): array
    {
        $now = CarbonImmutable::instance($now);
        $settled = DB::table('notification_logs')
            ->where('status', DeliveryStatus::Sending->value)
            ->where('updated_at', '<', $now->subSeconds(self::SENDING_TIMEOUT_SECONDS))
            ->whereNotNull('broadcast_id')
            ->update(['status' => DeliveryStatus::Uncertain->value, 'error' => 'Pengiriman terputus (worker berhenti); tidak dikirim ulang agar tidak ganda.', 'updated_at' => $now]);

        $stalled = DB::table('notification_broadcasts')
            ->where('status', BroadcastStatus::Sending->value)
            ->where('next_batch_at', '<', $now->subSeconds(self::STALL_SECONDS))
            ->get(['id', 'tenant_id', 'batches_sent']);

        foreach ($stalled as $broadcast) {
            SendBroadcastBatch::dispatch((int) $broadcast->tenant_id, (int) $broadcast->id, (int) $broadcast->batches_sent + 1);
        }

        return ['resumed' => $stalled->count(), 'settled' => $settled];
    }

    private function deliver(NotificationBroadcast $broadcast, int $logId): void
    {
        $claimed = DB::update(
            'update notification_logs set status = ?, attempts = attempts + 1, updated_at = ? where id = ? and status = ?
             and exists (select 1 from notification_broadcasts b where b.id = ? and b.status = ?)',
            [DeliveryStatus::Sending->value, now(), $logId, DeliveryStatus::Pending->value, $broadcast->id, BroadcastStatus::Sending->value],
        );

        if ($claimed !== 1) {
            return;
        }

        $log = NotificationLog::query()->findOrFail($logId);

        try {
            $receipt = $this->driver->send(OutgoingMessage::whatsApp((string) $log->payload['recipient'], (string) $log->payload['body']));
        } catch (ConnectionFailedException $exception) {
            $final = $log->attempts >= $broadcast->max_attempts;
            $log->update(['status' => $final ? DeliveryStatus::Failed->value : DeliveryStatus::Pending->value, 'error' => $exception->getMessage()]);

            return;
        } catch (RejectedException|InvalidArgumentException $exception) {
            $log->update(['status' => DeliveryStatus::Failed->value, 'error' => $exception->getMessage()]);

            return;
        } catch (TimeoutException $exception) {
            $log->update(['status' => DeliveryStatus::Uncertain->value, 'error' => $exception->getMessage().' Tidak dikirim ulang agar tidak ganda.']);

            return;
        } catch (Throwable $exception) {
            $log->update(['status' => DeliveryStatus::Uncertain->value, 'error' => $exception->getMessage()]);

            throw $exception;
        }

        $log->update([
            'status' => DeliveryStatus::Sent->value, 'sent_at' => now(), 'error' => null,
            'payload' => [...$log->payload, 'provider_message_id' => $receipt->providerMessageId],
        ]);
    }

    private function afterBatch(NotificationBroadcast $broadcast, int $number): void
    {
        $next = DB::transaction(function () use ($broadcast, $number): ?CarbonImmutable {
            $locked = NotificationBroadcast::query()->lockForUpdate()->findOrFail($broadcast->id);

            if ($locked->status !== BroadcastStatus::Sending || $locked->batches_sent !== $number - 1) {
                return null;
            }

            if (! $this->hasWork($locked)) {
                $locked->update(['status' => BroadcastStatus::Completed, 'batches_sent' => $number, 'finished_at' => now(), 'next_batch_at' => null]);

                return null;
            }

            if (! NotificationLog::query()->where('broadcast_id', $locked->id)->where('status', DeliveryStatus::Pending->value)->exists()) {
                // Only rows left "sending" by a dead worker: the watchdog settles them, then finishes the broadcast.
                $locked->update(['batches_sent' => $number, 'next_batch_at' => now()]);

                return null;
            }

            $nextAt = CarbonImmutable::now()->addSeconds($locked->batch_delay + ($locked->jitter > 0 ? random_int(0, $locked->jitter) : 0));
            $locked->update(['batches_sent' => $number, 'next_batch_at' => $nextAt]);

            return $nextAt;
        });

        if ($next !== null) {
            SendBroadcastBatch::dispatch($broadcast->tenant_id, $broadcast->id, $number + 1)->delay($next);
        }
    }

    private function hasWork(NotificationBroadcast $broadcast): bool
    {
        return NotificationLog::query()->where('broadcast_id', $broadcast->id)
            ->whereIn('status', [DeliveryStatus::Pending->value, DeliveryStatus::Sending->value])
            ->exists();
    }
}
