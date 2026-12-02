<?php

namespace Tests\Feature\Wallet;

use App\Modules\Core\Models\User;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Tenancy\TenantContext;
use Closure;
use Tests\TestCase;

/**
 * A reseller with a funded wallet and a hotspot profile (reseller price
 * Rp4.000, validity 1 day) in one tenant.
 */
abstract class VoucherTestCase extends TestCase
{
    protected User $reseller;

    protected ResellerWallet $wallet;

    protected HotspotProfile $profile;

    protected function createReseller(string $balance): void
    {
        $this->profile = HotspotProfile::factory()->create(['reseller_price' => '4000.00', 'validity_minutes' => 1440]);
        $this->reseller = User::factory()->create(['tenant_id' => $this->profile->tenant_id, 'branch_id' => null, 'area_id' => null]);
        $this->wallet = ResellerWallet::factory()->create(['tenant_id' => $this->profile->tenant_id, 'user_id' => $this->reseller->id, 'balance' => 0]);

        if (bccomp($balance, '0', 2) > 0) {
            $this->asTenant(fn () => app(WalletService::class)->credit($this->wallet->id, $balance, 'setoran-awal'));
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    protected function asTenant(Closure $callback, ?int $tenantId = null): mixed
    {
        return app(TenantContext::class)->run($tenantId ?? $this->profile->tenant_id, $callback);
    }
}
