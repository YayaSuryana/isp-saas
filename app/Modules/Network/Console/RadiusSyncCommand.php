<?php

namespace App\Modules\Network\Console;

use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Network\Services\RadiusProvisioner;
use Illuminate\Console\Command;

/**
 * Rebuilds the FreeRADIUS tables from routers, internet services, and
 * vouchers. Safe to run at any time (idempotent).
 */
class RadiusSyncCommand extends Command
{
    protected $signature = 'radius:sync {--tenant= : Hanya tenant dengan ID ini}';

    protected $description = 'Sinkronkan router, layanan internet, dan voucher ke tabel FreeRADIUS';

    public function handle(RadiusProvisioner $provisioner, TenantDirectory $tenants): int
    {
        $tenantId = $this->option('tenant') === null ? null : (int) $this->option('tenant');

        if ($tenantId !== null && ! $tenants->exists($tenantId)) {
            $this->error("Tenant {$tenantId} tidak ditemukan.");

            return self::FAILURE;
        }

        $counts = $provisioner->syncTenants($tenantId);

        $this->info("Disinkronkan: {$counts['routers']} router, {$counts['services']} layanan, {$counts['vouchers']} voucher.");
        $this->line('Router baru terbaca FreeRADIUS setelah restart: docker compose --profile radius restart freeradius');

        return self::SUCCESS;
    }
}
