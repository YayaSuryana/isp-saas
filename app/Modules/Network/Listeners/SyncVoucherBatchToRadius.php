<?php

namespace App\Modules\Network\Listeners;

use App\Modules\Network\Services\RadiusProvisioner;
use App\Modules\Wallet\Services\VoucherBatchGenerated;
use App\Modules\Wallet\Services\VoucherDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * New vouchers can log in once their batch is provisioned.
 */
class SyncVoucherBatchToRadius implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(
        private RadiusProvisioner $provisioner,
        private VoucherDirectory $vouchers,
        private TenantContext $tenantContext,
    ) {}

    public function handle(VoucherBatchGenerated $event): void
    {
        $this->tenantContext->run($event->tenantId, function () use ($event): void {
            foreach ($this->vouchers->forBatch($event->batchId) as $voucher) {
                $this->provisioner->syncVoucher($voucher);
            }
        });
    }
}
