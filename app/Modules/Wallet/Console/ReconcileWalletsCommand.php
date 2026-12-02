<?php

namespace App\Modules\Wallet\Console;

use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Wallet\Services\WalletDiscrepancy;
use App\Modules\Wallet\Services\WalletReconciler;
use Illuminate\Console\Command;

/**
 * Reports wallets whose balance does not match the ledger. Exit code 1
 * when any wallet differs, so a scheduler or CI can alert on it.
 */
class ReconcileWalletsCommand extends Command
{
    protected $signature = 'wallet:reconcile {--tenant= : Hanya tenant dengan ID ini}';

    protected $description = 'Periksa saldo setiap wallet reseller sama dengan jumlah mutasi ledger';

    public function handle(WalletReconciler $reconciler, TenantDirectory $tenants): int
    {
        $tenantId = $this->option('tenant') === null ? null : (int) $this->option('tenant');

        if ($tenantId !== null && ! $tenants->exists($tenantId)) {
            $this->error("Tenant {$tenantId} tidak ditemukan.");

            return self::FAILURE;
        }

        ['wallets' => $wallets, 'discrepancies' => $discrepancies] = $reconciler->reconcile($tenantId);

        if ($discrepancies === []) {
            $this->info("Semua {$wallets} wallet cocok dengan ledger.");

            return self::SUCCESS;
        }

        $this->error(count($discrepancies)." dari {$wallets} wallet tidak cocok dengan ledger.");
        $this->table(
            ['Tenant', 'Wallet', 'Saldo', 'Jumlah ledger', 'balance_after terakhir', 'Selisih', 'Masalah'],
            array_map(fn (WalletDiscrepancy $item): array => [
                $item->tenantId, $item->walletCode, $item->balance, $item->ledgerTotal,
                $item->lastBalanceAfter ?? '–', $item->difference(), $item->reason,
            ], $discrepancies),
        );

        return self::FAILURE;
    }
}
