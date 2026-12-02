<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\IsolirService;
use Illuminate\Console\Command;

/**
 * Daily auto-isolation. The scheduler runs this every 15 minutes; each
 * tenant runs once per local day after its isolation_time (ISO-C).
 */
class BillingIsolateCommand extends Command
{
    protected $signature = 'billing:isolate
        {--tenant=* : Hanya tenant dengan ID ini}
        {--force : Jalankan sekarang, walau belum jamnya atau sudah jalan hari ini}
        {--sync : Jalankan job isolir di proses ini, bukan lewat queue}';

    protected $description = 'Isolir layanan dengan tagihan lewat masa tenggang dan buka isolir yang sudah lunas';

    public function handle(IsolirService $isolir): int
    {
        if ($this->option('sync')) {
            config(['queue.default' => 'sync']);
        }

        $tenantIds = $this->option('tenant') === [] ? null : array_map('intval', $this->option('tenant'));
        $result = $isolir->runDue(now(), $tenantIds, (bool) $this->option('force'));

        foreach ($result as $tenantId => $counts) {
            $this->line("Tenant {$tenantId}: {$counts['isolations']} isolir dan {$counts['restorations']} buka isolir diantrekan.");
        }

        if ($result === []) {
            $this->line('Tidak ada tenant yang dijalankan: belum jam isolirnya atau sudah jalan hari ini. Pakai --force untuk menjalankan ulang.');
        }

        return self::SUCCESS;
    }
}
