<?php

namespace App\Modules\Wallet\Services;

use App\Modules\Core\Services\TenantDirectory;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Shared\Tenancy\TenantContext;

/**
 * Checks every wallet against its ledger (docs/schema.md: balance =
 * balance_after of the last row = sum of all movements):
 *
 * 1. balance equals credits minus debits,
 * 2. balance equals balance_after of the newest row (0 without rows),
 * 3. each row's balance_after equals the previous one plus its movement.
 *
 * Works tenant by tenant through TenantContext::run().
 */
class WalletReconciler
{
    public function __construct(
        private TenantContext $tenantContext,
        private TenantDirectory $tenants,
    ) {}

    /**
     * @return array{wallets: int, discrepancies: list<WalletDiscrepancy>}
     */
    public function reconcile(?int $tenantId = null): array
    {
        $wallets = 0;
        $discrepancies = [];

        foreach ($tenantId === null ? $this->tenants->ids() : [$tenantId] as $id) {
            $this->tenantContext->run($id, function () use ($id, &$wallets, &$discrepancies): void {
                foreach (ResellerWallet::query()->orderBy('id')->cursor() as $wallet) {
                    $wallets++;
                    $discrepancy = $this->check($id, $wallet);

                    if ($discrepancy !== null) {
                        $discrepancies[] = $discrepancy;
                    }
                }
            });
        }

        return ['wallets' => $wallets, 'discrepancies' => $discrepancies];
    }

    private function check(int $tenantId, ResellerWallet $wallet): ?WalletDiscrepancy
    {
        $balance = bcadd((string) $wallet->getRawOriginal('balance'), '0', 2);
        $running = '0.00';
        $lastBalanceAfter = null;
        $brokenAt = null;

        $rows = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->orderBy('id')
            ->toBase()
            ->cursor(['code', 'type', 'amount', 'balance_after']);

        foreach ($rows as $row) {
            $running = $row->type === WalletTransactionType::Debit->value
                ? bcsub($running, (string) $row->amount, 2)
                : bcadd($running, (string) $row->amount, 2);
            $lastBalanceAfter = bcadd((string) $row->balance_after, '0', 2);

            if ($brokenAt === null && bccomp($lastBalanceAfter, $running, 2) !== 0) {
                $brokenAt = $row->code;
            }
        }

        $reason = match (true) {
            bccomp($balance, $running, 2) !== 0 => 'Saldo berbeda dengan jumlah mutasi ledger.',
            $lastBalanceAfter !== null && bccomp($balance, $lastBalanceAfter, 2) !== 0 => 'Saldo berbeda dengan balance_after baris terakhir.',
            $brokenAt !== null => "Rantai balance_after putus di {$brokenAt}.",
            default => null,
        };

        return $reason === null ? null : new WalletDiscrepancy(
            $tenantId, $wallet->id, $wallet->code, $balance, $running, $lastBalanceAfter, $reason,
        );
    }
}
