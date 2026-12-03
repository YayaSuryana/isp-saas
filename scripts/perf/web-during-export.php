<?php

/*
 * PERF-2 for exports (docs/performa.md): admin pages stay under 2 s p95
 * while the worker writes a 50 000-row export. Run in the app container,
 * with the worker on:
 *
 *   docker compose --profile queue up -d
 *   docker compose exec app php scripts/perf/web-during-export.php --email=keuangan@demo-nusantara.test
 *
 * Adds --rows synthetic invoices of the current month to the user's tenant
 * (customer code PERFX-<run>-n), signs in over HTTP, asks for an invoice
 * export of that month, and requests the pages below with --concurrency
 * parallel connections until the export is done. Then it removes the
 * synthetic rows, the export, and its file. The password is DEMO_PASSWORD.
 * --baseline=N: same data, no export, N requests (for comparison).
 */

use App\Modules\Billing\Services\BillingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$options = getopt('', ['email:', 'base::', 'rows::', 'format::', 'concurrency::', 'timeout::', 'baseline::']);
$baseline = (int) ($options['baseline'] ?? 0);
$email = (string) ($options['email'] ?? '');
$base = rtrim((string) ($options['base'] ?? 'http://nginx'), '/');
$rows = max(1, (int) ($options['rows'] ?? 50000));
$format = in_array($options['format'] ?? 'csv', ['csv', 'xlsx'], true) ? $options['format'] ?? 'csv' : 'csv';
$concurrency = max(1, min(20, (int) ($options['concurrency'] ?? 3)));
$timeout = (int) ($options['timeout'] ?? 300);
$password = (string) config('demo.password');
$paths = ['/dashboard', '/billing', '/exports', '/customers'];

$user = DB::table('users')->where('email', $email)->first(['id', 'tenant_id']);

if ($user === null || $password === '') {
    fwrite(STDERR, "Pengguna --email tidak ditemukan atau DEMO_PASSWORD kosong.\n");
    exit(1);
}

$tenant = (int) $user->tenant_id;
$run = Str::lower(Str::random(6));
$month = CarbonImmutable::now(BillingSettings::forTenant($tenant)->timezone)->startOfMonth();
$area = DB::table('areas')->where('tenant_id', $tenant)->orderBy('id')->first(['id', 'branch_id']);
$profile = DB::table('router_profiles')->where('tenant_id', $tenant)->orderBy('id')->first(['id', 'router_id']);
$package = DB::table('billing_packages')->where('tenant_id', $tenant)->orderBy('id')->value('id');

$cleanup = function () use ($tenant, $run): void {
    $customers = DB::table('customers')->where('tenant_id', $tenant)->where('code', 'like', "PERFX-{$run}-%")->select('id');
    DB::table('invoices')->where('tenant_id', $tenant)->whereIn('customer_id', $customers)->delete();
    DB::table('internet_services')->where('tenant_id', $tenant)->whereIn('customer_id', $customers)->delete();
    DB::table('customers')->where('tenant_id', $tenant)->where('code', 'like', "PERFX-{$run}-%")->delete();
};

$seedStarted = microtime(true);
DB::statement(<<<'SQL'
    insert into customers (tenant_id, code, branch_id, area_id, name, status, created_at, updated_at)
    select ?, 'PERFX-' || ? || '-' || n, ?, ?, 'Uji Ekspor ' || n, 'active', now(), now() from generate_series(1, ?) as n
    SQL, [$tenant, $run, $area->branch_id, $area->id, $rows]);
DB::statement(<<<'SQL'
    insert into internet_services (tenant_id, code, customer_id, router_id, profile_id, billing_package_id, service_type, username, password, billing_cycle, status, created_at, updated_at)
    select ?, 'SVX-' || c.id, c.id, ?, ?, ?, 'pppoe', 'perfx' || c.id, 'rahasia', 'monthly', 'active', now(), now()
    from customers c where c.tenant_id = ? and c.code like ?
    SQL, [$tenant, $profile->router_id, $profile->id, $package, $tenant, "PERFX-{$run}-%"]);
DB::statement(<<<'SQL'
    insert into invoices (tenant_id, customer_id, internet_service_id, invoice_number, period_month, period_year, period_start, period_end,
        subtotal, tax, discount, penalty, total, status, due_date, created_at, updated_at)
    select ?, s.customer_id, s.id, 'INV-PERFX-' || s.id, ?, ?, ?, ?, 120000, 13200, 0, 0, 133200, 'unpaid', ?, now(), now()
    from internet_services s where s.tenant_id = ? and s.code like 'SVX-%' and s.customer_id in (select id from customers where tenant_id = ? and code like ?)
    SQL, [$tenant, $month->month, $month->year, $month->toDateString(), $month->endOfMonth()->toDateString(), $month->addDays(9)->toDateString(), $tenant, $tenant, "PERFX-{$run}-%"]);
printf("%d tagihan uji dibuat dalam %.1f s (periode %s)\n", $rows, microtime(true) - $seedStarted, $month->format('Y-m'));

$jar = tempnam(sys_get_temp_dir(), 'perf-jar');
$http = function (string $method, string $path, array $form = []) use ($base, $jar): array {
    $curl = curl_init($base.$path);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_POSTFIELDS => $form === [] ? null : http_build_query($form),
    ]);
    $started = microtime(true);
    $body = (string) curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    return [$status, $body, (microtime(true) - $started) * 1000];
};
$token = fn (string $html): string => preg_match('/name="_token" value="([^"]+)"/', $html, $match) === 1 ? $match[1] : '';
$exportId = null;

try {
    [, $login] = $http('GET', '/login');
    [$status] = $http('POST', '/login', ['_token' => $token($login), 'email' => $email, 'password' => $password]);

    if ($status !== 302) {
        throw new RuntimeException("Login gagal (HTTP {$status}).");
    }

    [, $billing] = $http('GET', '/billing?period='.$month->format('Y-m'));

    if ($baseline > 0) {
        $exportId = null;
    }

    $lastBefore = (int) DB::table('exports')->where('user_id', $user->id)->max('id');
    if ($baseline === 0) {
        [$status, , $postMs] = $http('POST', '/exports', ['_token' => $token($billing), 'type' => 'invoices', 'format' => $format, 'period' => $month->format('Y-m')]);
        $exportId = DB::table('exports')->where('user_id', $user->id)->where('id', '>', $lastBefore)->value('id');

        if ($status !== 302 || $exportId === null) {
            throw new RuntimeException("Ekspor tidak masuk antrean (HTTP {$status}).");
        }

        printf("POST /exports: %.0f ms, ekspor #%d\n", $postMs, $exportId);
    }

    $latencies = [];
    $byPath = [];
    $errors = 0;
    $multi = curl_multi_init();
    $handles = [];
    $queued = 0;
    $add = function () use (&$queued, &$handles, $multi, $paths, $base, $jar): void {
        $path = $paths[$queued % count($paths)];
        $curl = curl_init($base.$path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30]);
        curl_multi_add_handle($multi, $curl);
        $handles[(int) $curl] = [$path, microtime(true)];
        $queued++;
    };
    $state = fn (): ?object => DB::table('exports')->where('id', $exportId)->first(['status', 'row_count', 'started_at', 'finished_at']);
    $started = microtime(true);

    for ($i = 0; $i < $concurrency; $i++) {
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
        }

        $current = $baseline > 0 ? null : $state();
        $finished = $baseline > 0 ? $queued >= $baseline : ($current === null || in_array($current->status, ['done', 'failed'], true) || microtime(true) - $started > $timeout);

        while (! $finished && count($handles) < $concurrency) {
            $add();
        }
    } while (! $finished || $handles !== []);

    $current = $baseline > 0 ? (object) ['status' => 'done', 'row_count' => 0, 'started_at' => null, 'finished_at' => null] : $state();
    $percentile = function (array $values, float $p): float {
        sort($values);

        return $values[max(0, (int) ceil($p / 100 * count($values)) - 1)];
    };

    if ($baseline > 0) {
        echo "Tanpa ekspor (pembanding)\n";
    } else {
        printf("Ekspor %s: status %s, %s baris, worker %s s\n", $format, $current->status ?? '-', number_format((int) ($current->row_count ?? 0), 0, ',', '.'),
            $current?->started_at && $current?->finished_at ? CarbonImmutable::parse($current->started_at)->diffInSeconds(CarbonImmutable::parse($current->finished_at)) : '-');
    }

    printf("%d permintaan (%d paralel), %d bukan 200\n", count($latencies), $concurrency, $errors);
    printf("p50 %.0f ms, p95 %.0f ms, maks %.0f ms\n", $percentile($latencies, 50), $percentile($latencies, 95), max($latencies));

    foreach ($byPath as $path => $values) {
        printf("  %-12s p95 %.0f ms (%d)\n", $path, $percentile($values, 95), count($values));
    }

    $exitCode = $errors > 0 || $percentile($latencies, 95) >= 2000 || ($current->status ?? '') !== 'done' ? 1 : 0;
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage()."\n");
    $exitCode = 1;
} finally {
    if ($exportId !== null) {
        $file = DB::table('exports')->where('id', $exportId)->value('file_path');

        if ($file !== null) {
            Storage::disk('local')->delete($file);
        }

        DB::table('exports')->where('id', $exportId)->delete();
    }

    $cleanup();
    echo "Data uji, ekspor, dan berkasnya dihapus.\n";
}

exit($exitCode);
