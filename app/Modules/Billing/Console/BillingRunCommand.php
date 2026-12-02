<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Jobs\RunBillingCycle;
use App\Modules\Core\Services\TenantDirectory;
use Illuminate\Console\Command;

/**
 * Queues the daily billing cycle for every tenant (or the ones given). The
 * scheduler runs this daily; --sync runs it here and prints the counts.
 */
class BillingRunCommand extends Command
{
    protected $signature = 'billing:run
        {--tenant=* : Hanya tenant dengan ID ini}
        {--sync : Jalankan langsung di proses ini, bukan lewat queue}';

    protected $description = 'Buat invoice periode berjalan dan hitung ulang denda keterlambatan per tenant';

    public function handle(TenantDirectory $tenants): int
    {
        $ids = $this->option('tenant') === [] ? $tenants->ids() : array_map('intval', $this->option('tenant'));

        foreach ($ids as $tenantId) {
            if (! $this->option('sync')) {
                RunBillingCycle::dispatch($tenantId);

                continue;
            }

            $result = $this->laravel->call([new RunBillingCycle($tenantId), 'handle']);
            $this->line(sprintf(
                'Tenant %d: %d invoice dibuat, %d sudah ada, %d layanan dilewati; denda %d diperiksa, %d berubah.',
                $tenantId, $result['invoices']['created'], $result['invoices']['existing'], $result['invoices']['skipped'],
                $result['penalties']['checked'], $result['penalties']['changed'],
            ));
        }

        if (! $this->option('sync')) {
            $this->info(count($ids).' tenant diantrekan untuk siklus tagihan.');
        }

        return self::SUCCESS;
    }
}
