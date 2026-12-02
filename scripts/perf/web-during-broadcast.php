<?php

/*
 * PERF-2 (docs/performa.md): p95 of admin pages < 2 s while a WhatsApp
 * broadcast is being sent. Run in the app container, with the worker on:
 *
 *   docker compose --profile queue up -d
 *   docker compose exec app php scripts/perf/web-during-broadcast.php --email=noc@demo-nusantara.test
 *
 * Starts a broadcast of --recipients synthetic numbers in the user's tenant
 * (batch --batch-size every --batch-delay seconds, sent by the worker), signs
 * in over HTTP, requests the pages below --requests times with
 * --concurrency parallel connections, then cancels the broadcast. The
 * password is DEMO_PASSWORD. The synthetic rows stay in notification_logs
 * (dedup key "perf:{run}:{n}").
 */

use App\Modules\Helpdesk\Models\NotificationBroadcast;
use App\Modules\Helpdesk\Services\BroadcastKind;
use App\Modules\Helpdesk\Services\BroadcastService;
use App\Modules\Helpdesk\Services\NotificationRecipient;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$options = getopt('', ['email:', 'base::', 'recipients::', 'batch-size::', 'batch-delay::', 'requests::', 'concurrency::', 'json']);
$email = (string) ($options['email'] ?? '');
$base = rtrim((string) ($options['base'] ?? 'http://nginx'), '/');
$recipients = (int) ($options['recipients'] ?? 1000);
$batchSize = (int) ($options['batch-size'] ?? 50);
$batchDelay = (int) ($options['batch-delay'] ?? 10);
$total = (int) ($options['requests'] ?? 300);
$concurrency = max(1, min(50, (int) ($options['concurrency'] ?? 10)));
$password = (string) config('demo.password');
$paths = ['/dashboard', '/tickets', '/tickets/gamas', '/billing', '/customers', '/system-status'];

$user = DB::table('users')->where('email', $email)->first(['id', 'tenant_id']);

if ($user === null || $password === '') {
    fwrite(STDERR, "Pengguna --email tidak ditemukan atau DEMO_PASSWORD kosong.\n");
    exit(1);
}

$jar = tempnam(sys_get_temp_dir(), 'perf-jar');
$http = function (string $method, string $path, array $form = []) use ($base, $jar): array {
    $curl = curl_init($base.$path);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_POSTFIELDS => $form === [] ? null : http_build_query($form),
    ]);
    $body = (string) curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    return [$status, $body];
};

[, $login] = $http('GET', '/login');
preg_match('/name="_token" value="([^"]+)"/', $login, $token);
[$status] = $http('POST', '/login', ['_token' => $token[1] ?? '', 'email' => $email, 'password' => $password]);

if ($status !== 302) {
    fwrite(STDERR, "Login gagal (HTTP {$status}).\n");
    exit(1);
}

$run = Str::lower(Str::random(6));
$broadcast = app(TenantContext::class)->run((int) $user->tenant_id, function () use ($user, $recipients, $run, $batchSize, $batchDelay): NotificationBroadcast {
    $service = app(BroadcastService::class);
    $broadcast = $service->create((int) $user->tenant_id, BroadcastKind::BillingReminder);
    $broadcast->update(['batch_size' => $batchSize, 'batch_delay' => $batchDelay, 'jitter' => 0]);
    $service->addRecipients($broadcast, (function () use ($recipients, $run): iterable {
        for ($i = 1; $i <= $recipients; $i++) {
            yield new NotificationRecipient("perf:{$run}:{$i}", '0899'.str_pad((string) $i, 8, '0', STR_PAD_LEFT), "Uji beban {$run} #{$i}");
        }
    })());
    $service->begin($broadcast);

    return $broadcast;
});
$sent = fn (): int => DB::table('notification_logs')->where('broadcast_id', $broadcast->id)->where('status', 'sent')->count();
usleep(1_500_000);
$sentBefore = $sent();

$latencies = [];
$byPath = [];
$errors = 0;
$multi = curl_multi_init();
$queued = 0;
$handles = [];
$add = function () use (&$queued, &$handles, $multi, $paths, $base, $jar): void {
    $path = $paths[$queued % count($paths)];
    $curl = curl_init($base.$path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30]);
    curl_multi_add_handle($multi, $curl);
    $handles[(int) $curl] = [$path, microtime(true)];
    $queued++;
};

$started = microtime(true);
for ($i = 0; $i < min($concurrency, $total); $i++) {
    $add();
}

do {
    curl_multi_exec($multi, $running);
    curl_multi_select($multi, 0.05);

    while (($done = curl_multi_info_read($multi)) !== false) {
        $curl = $done['handle'];
        [$path, $at] = $handles[(int) $curl];
        $ms = (microtime(true) - $at) * 1000;
        $latencies[] = $ms;
        $byPath[$path][] = $ms;
        $errors += curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200 ? 0 : 1;
        curl_multi_remove_handle($multi, $curl);
        curl_close($curl);
        unset($handles[(int) $curl]);

        if ($queued < $total) {
            $add();
        }
    }
} while ($running > 0 || $handles !== []);

$elapsed = microtime(true) - $started;
$sentAfter = $sent();
app(TenantContext::class)->run((int) $user->tenant_id, fn () => app(BroadcastService::class)->cancel(NotificationBroadcast::query()->find($broadcast->id), null));

$percentile = function (array $values, float $p): float {
    sort($values);

    return $values[max(0, (int) ceil($p / 100 * count($values)) - 1)];
};
$result = [
    'requests' => count($latencies), 'concurrency' => $concurrency, 'errors' => $errors, 'seconds' => round($elapsed, 1),
    'p50_ms' => round($percentile($latencies, 50), 1), 'p95_ms' => round($percentile($latencies, 95), 1),
    'p99_ms' => round($percentile($latencies, 99), 1), 'max_ms' => round(max($latencies), 1),
    'per_path_p95_ms' => array_map(fn (array $values): float => round($percentile($values, 95), 1), $byPath),
    'broadcast' => ['id' => $broadcast->id, 'recipients' => $recipients, 'sent_before' => $sentBefore, 'sent_after' => $sentAfter],
];

if (isset($options['json'])) {
    echo json_encode($result, JSON_PRETTY_PRINT).PHP_EOL;
} else {
    printf("%d permintaan (%d paralel) dalam %.1f s, %d bukan 200\n", $result['requests'], $concurrency, $elapsed, $errors);
    printf("p50 %.1f ms, p95 %.1f ms, p99 %.1f ms, maks %.1f ms\n", $result['p50_ms'], $result['p95_ms'], $result['p99_ms'], $result['max_ms']);
    foreach ($result['per_path_p95_ms'] as $path => $p95) {
        printf("  %-16s p95 %.1f ms\n", $path, $p95);
    }
    printf("Siaran #%d: %d terkirim saat mulai, %d saat selesai (dari %d)\n", $broadcast->id, $sentBefore, $sentAfter, $recipients);
}

exit($errors > 0 || $result['p95_ms'] >= 2000 ? 1 : 0);
