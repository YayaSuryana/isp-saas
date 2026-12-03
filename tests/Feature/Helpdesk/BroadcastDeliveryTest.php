<?php

namespace Tests\Feature\Helpdesk;

use App\Modules\Helpdesk\Models\NotificationBroadcast;
use App\Modules\Helpdesk\Services\BroadcastKind;
use App\Modules\Helpdesk\Services\BroadcastService;
use App\Modules\Helpdesk\Services\NotificationRecipient;
use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RecordedCall;
use App\Shared\Integrations\TimeoutException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * The broadcast engine (decisions NTF-A to NTF-E): staged batches with
 * delay and jitter, no duplicates, retries, cancel, and the watchdog.
 * The fake driver records the application clock of every send.
 */
class BroadcastDeliveryTest extends BroadcastTestCase
{
    private function start(int $count, string $prefix = 'tes'): ?NotificationBroadcast
    {
        $recipients = (function () use ($count, $prefix): iterable {
            for ($i = 1; $i <= $count; $i++) {
                yield new NotificationRecipient("{$prefix}:{$i}", '0813'.str_pad((string) $i, 8, '0', STR_PAD_LEFT), "Pesan {$i}");
            }
        })();

        return app(BroadcastService::class)->start($this->tenant->id, BroadcastKind::BillingReminder, $recipients);
    }

    /**
     * @return list<int> send times of the fake, whole seconds
     */
    private function sendTimes(): array
    {
        return array_map(fn (RecordedCall $call): int => (int) floor($call->calledAt), $this->messages->calls('send'));
    }

    private function statuses(int $broadcastId): array
    {
        return DB::table('notification_logs')->where('broadcast_id', $broadcastId)->selectRaw('status, count(*) as total')->groupBy('status')->orderBy('status')->pluck('total', 'status')->map(fn ($n) => (int) $n)->all();
    }

    public function test_a_thousand_recipients_are_sent_in_staged_batches_without_duplicates(): void
    {
        $this->helpdeskSetting('broadcast_batch_size', '50');
        $this->helpdeskSetting('broadcast_batch_delay', '60');
        $this->helpdeskSetting('broadcast_jitter', '15');
        $started = now()->getTimestamp();

        $broadcast = $this->start(1000);

        $this->assertSame(1000, DB::table('notification_logs')->where('broadcast_id', $broadcast->id)->count());
        $this->work();
        $this->assertCount(50, $this->messages->sent(), 'Batch pertama langsung.');

        $next = NotificationBroadcast::query()->withoutGlobalScopes()->find($broadcast->id)->next_batch_at;
        $this->later($next->getTimestamp() - now()->getTimestamp() - 1);
        $this->work();
        $this->assertCount(50, $this->messages->sent(), 'Sedetik sebelum jadwal batch berikutnya: belum ada yang dikirim.');

        $this->drain();

        $times = $this->sendTimes();
        $this->assertCount(1000, $times);
        $batches = array_count_values($times);
        $this->assertCount(20, $batches, '20 batch.');
        $this->assertSame([50], array_values(array_unique($batches)), '50 pesan per batch.');
        $starts = array_keys($batches);
        sort($starts);
        $this->assertSame($started, $starts[0]);

        foreach (array_slice($starts, 1) as $i => $start) {
            $gap = $start - $starts[$i];
            $this->assertGreaterThanOrEqual(60, $gap, "Jeda batch {$i}.");
            $this->assertLessThanOrEqual(75, $gap, "Jeda + jitter batch {$i}.");
        }

        $recipients = array_map(fn ($message) => $message->recipient, $this->messages->sent());
        $this->assertCount(1000, array_unique($recipients), 'Tiap nomor tepat sekali.');
        $this->assertSame(['sent' => 1000], $this->statuses($broadcast->id));
        $this->assertSame(0, DB::table('notification_logs')->where('broadcast_id', $broadcast->id)->whereNull('sent_at')->count());
        $this->assertSame(['completed', 20], array_values((array) DB::table('notification_broadcasts')->where('id', $broadcast->id)->select('status', 'batches_sent')->first()));
        $this->assertNotSame(1, count(array_unique(array_map(fn ($i) => $starts[$i + 1] - $starts[$i], range(0, 18)))), 'Jitter membuat jeda tidak seragam.');
    }

    public function test_the_same_messages_again_are_not_sent_twice(): void
    {
        $first = $this->start(30);
        $this->drain();

        $this->assertNull($this->start(30), 'Semua kunci sudah dipakai: tidak ada siaran baru.');
        $this->assertCount(30, $this->messages->sent());
        $this->assertSame(30, DB::table('notification_logs')->count());

        app(BroadcastService::class)->runBatch($this->tenant->id, $first->id, 1);
        $this->assertCount(30, $this->messages->sent(), 'Batch yang sudah jalan tidak mengirim lagi.');
    }

    public function test_cancelling_stops_before_the_next_message(): void
    {
        $this->helpdeskSetting('broadcast_batch_size', '10');
        $broadcast = $this->start(35);
        $this->work();

        app(TenantContext::class)->run($this->tenant->id, fn () => app(BroadcastService::class)->cancel(NotificationBroadcast::query()->find($broadcast->id), null));
        $this->drain();

        $this->assertCount(10, $this->messages->sent());
        $this->assertSame(['cancelled' => 25, 'sent' => 10], $this->statuses($broadcast->id));
        $this->assertSame('cancelled', DB::table('notification_broadcasts')->where('id', $broadcast->id)->value('status'));
    }

    public function test_provider_errors_retry_only_when_nothing_was_sent(): void
    {
        $this->helpdeskSetting('broadcast_batch_size', '10');
        $this->messages->rejectRecipient('6281300000002');
        $this->messages->failNext('send', new ConnectionFailedException('WhatsApp tidak bisa dihubungi.'));
        $broadcast = $this->start(5);
        $this->work();

        $this->assertSame(['failed' => 1, 'pending' => 1, 'sent' => 3], $this->statuses($broadcast->id), 'Pesan 1 gagal sambung: menunggu batch berikutnya. Pesan 2 ditolak.');

        $this->messages->failNext('send', new TimeoutException('Tidak ada jawaban.'));
        $this->drain();

        $this->assertSame(['failed' => 1, 'sent' => 3, 'uncertain' => 1], $this->statuses($broadcast->id));
        $uncertain = DB::table('notification_logs')->where('status', 'uncertain')->first();
        $this->assertSame([2, 'Tidak ada jawaban. Tidak dikirim ulang agar tidak ganda.'], [$uncertain->attempts, $uncertain->error]);
        $this->assertSame(['tes:1'], DB::table('notification_logs')->where('status', 'uncertain')->pluck('dedup_key')->all());
    }

    public function test_every_try_used_marks_the_recipient_failed(): void
    {
        $this->helpdeskSetting('broadcast_max_attempts', '2');
        $this->messages->failAlways(new ConnectionFailedException('WhatsApp tidak bisa dihubungi.'));
        $broadcast = $this->start(3);

        $this->drain();

        $this->assertSame(['failed' => 3], $this->statuses($broadcast->id));
        $this->assertCount(6, $this->messages->calls('send'), '2 percobaan × 3 penerima.');
        $this->assertSame('completed', DB::table('notification_broadcasts')->where('id', $broadcast->id)->value('status'));
    }

    public function test_the_watchdog_resumes_a_broadcast_whose_batch_job_was_lost(): void
    {
        $this->helpdeskSetting('broadcast_batch_size', '10');
        $broadcast = $this->start(25);
        $this->work();
        DB::table('jobs')->delete();
        DB::table('notification_logs')->where('broadcast_id', $broadcast->id)->where('status', 'pending')->limit(1)->update(['status' => 'sending']);

        $this->later(60 + 15 + BroadcastService::STALL_SECONDS + 1);
        Artisan::call('helpdesk:broadcasts-resume');
        $this->assertStringContainsString('1 siaran dilanjutkan', Artisan::output());
        $this->drain();
        $this->assertSame(['sending' => 1, 'sent' => 24], $this->statuses($broadcast->id), 'Baris "sending" belum lewat 10 menit.');

        $this->later(BroadcastService::SENDING_TIMEOUT_SECONDS);
        Artisan::call('helpdesk:broadcasts-resume');
        $this->drain();

        $this->assertSame(['sent' => 24, 'uncertain' => 1], $this->statuses($broadcast->id));
        $this->assertSame('completed', DB::table('notification_broadcasts')->where('id', $broadcast->id)->value('status'));
        $this->assertCount(24, array_unique(array_map(fn ($message) => $message->recipient, $this->messages->sent())));
    }
}
