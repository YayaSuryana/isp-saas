<?php

/*
 * Uji beban autentikasi FreeRADIUS (S3.4, target docs/performa.md:
 * p95 < 100 ms). Jalankan di kontainer app, dengan FreeRADIUS menyala:
 *
 *   docker compose --profile radius up -d
 *   docker compose exec app php artisan radius:sync
 *   docker compose exec app php scripts/radius/load-test.php --requests=1000 --concurrency=20
 *
 * Mengirim Access-Request PAP (RFC 2865, dengan Message-Authenticator)
 * lewat UDP ke RADIUS_HOST:1812 dengan secret klien docker_network
 * (RADIUS_DOCKER_SECRET), memakai kredensial pengguna aktif dari radcheck.
 * Latensi diukur per permintaan, dari kirim sampai jawaban diterima.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$options = getopt('', ['requests::', 'concurrency::', 'timeout::', 'json']);
$total = (int) ($options['requests'] ?? 1000);
$concurrency = max(1, min(255, (int) ($options['concurrency'] ?? 20)));
$timeoutSeconds = (float) ($options['timeout'] ?? 3);
$host = (string) env('RADIUS_HOST', 'freeradius');
$secret = (string) env('RADIUS_DOCKER_SECRET', '');

if ($secret === '') {
    fwrite(STDERR, "RADIUS_DOCKER_SECRET kosong. Isi di .env (lihat .env.example).\n");
    exit(1);
}

// Active PPPoE users only (not isolated): every request should be accepted.
$users = DB::table('radcheck as c')
    ->join('radusergroup as g', 'g.username', '=', 'c.username')
    ->where('c.attribute', 'Cleartext-Password')
    ->where('g.groupname', 'like', '%-ppp-%')
    ->orderBy('c.username')
    ->get(['c.username', 'c.value'])
    ->map(fn ($row) => [$row->username, $row->value])
    ->all();

if ($users === []) {
    fwrite(STDERR, "Tidak ada pengguna aktif di radcheck. Jalankan: php artisan radius:sync\n");
    exit(1);
}

$socket = stream_socket_client("udp://{$host}:1812", $errorCode, $errorMessage);

if ($socket === false) {
    fwrite(STDERR, "Tidak bisa membuka UDP ke {$host}:1812: {$errorMessage}\n");
    exit(1);
}

stream_set_blocking($socket, false);

/**
 * Access-Request with User-Name, User-Password (RFC 2865 5.2 hiding),
 * NAS-IP-Address, and Message-Authenticator (RFC 3579).
 */
function accessRequest(int $id, string $username, string $password, string $secret): string
{
    $authenticator = random_bytes(16);

    $padded = str_pad($password, (int) (ceil(max(1, strlen($password)) / 16) * 16), "\0");
    $hidden = '';
    $previous = $authenticator;

    foreach (str_split($padded, 16) as $block) {
        $previous = $block ^ md5($secret.$previous, true);
        $hidden .= $previous;
    }

    $attribute = fn (int $type, string $value): string => chr($type).chr(strlen($value) + 2).$value;
    $attributes = $attribute(1, $username).$attribute(2, $hidden).$attribute(4, inet_pton('127.0.0.1'));

    $build = fn (string $messageAuthenticator): string => chr(1).chr($id).pack('n', 20 + strlen($attributes) + 18)
        .$authenticator.$attributes.$attribute(80, $messageAuthenticator);

    return $build(hash_hmac('md5', $build(str_repeat("\0", 16)), $secret, true));
}

$latencies = [];
$accepted = 0;
$rejected = 0;
$timedOut = 0;
$pending = [];
$sent = 0;
$nextId = 0;
$started = hrtime(true);

while ($sent < $total || $pending !== []) {
    while ($sent < $total && count($pending) < $concurrency) {
        while (isset($pending[$nextId])) {
            $nextId = ($nextId + 1) % 256;
        }

        [$username, $password] = $users[$sent % count($users)];
        fwrite($socket, accessRequest($nextId, $username, $password, $secret));
        $pending[$nextId] = hrtime(true);
        $nextId = ($nextId + 1) % 256;
        $sent++;
    }

    $read = [$socket];
    $write = $except = null;

    if (stream_select($read, $write, $except, 0, 50000) > 0) {
        while (($packet = fread($socket, 4096)) !== false && $packet !== '') {
            $id = ord($packet[1]);

            if (! isset($pending[$id])) {
                continue;
            }

            $latencies[] = (hrtime(true) - $pending[$id]) / 1e6;
            unset($pending[$id]);
            ord($packet[0]) === 2 ? $accepted++ : $rejected++;
        }
    }

    $now = hrtime(true);

    foreach ($pending as $id => $sentAt) {
        if (($now - $sentAt) / 1e9 > $timeoutSeconds) {
            unset($pending[$id]);
            $timedOut++;
        }
    }
}

$elapsed = (hrtime(true) - $started) / 1e9;
sort($latencies);

$percentile = function (float $p) use ($latencies): float {
    if ($latencies === []) {
        return 0.0;
    }

    return $latencies[(int) max(0, ceil($p / 100 * count($latencies)) - 1)];
};

$result = [
    'requests' => $total,
    'concurrency' => $concurrency,
    'users' => count($users),
    'accepted' => $accepted,
    'rejected' => $rejected,
    'timed_out' => $timedOut,
    'duration_seconds' => round($elapsed, 2),
    'requests_per_second' => round($total / max($elapsed, 0.001), 1),
    'p50_ms' => round($percentile(50), 2),
    'p95_ms' => round($percentile(95), 2),
    'p99_ms' => round($percentile(99), 2),
    'max_ms' => round($latencies === [] ? 0 : end($latencies), 2),
];

if (isset($options['json'])) {
    echo json_encode($result, JSON_PRETTY_PRINT).PHP_EOL;
} else {
    foreach ($result as $key => $value) {
        printf("%-20s %s\n", $key, $value);
    }
}

exit($accepted === $total ? 0 : 1);
