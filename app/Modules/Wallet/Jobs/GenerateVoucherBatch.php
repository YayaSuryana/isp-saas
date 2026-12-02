<?php

namespace App\Modules\Wallet\Jobs;

use App\Modules\Wallet\Services\InsufficientBalanceException;
use App\Modules\Wallet\Services\VoucherBatchException;
use App\Modules\Wallet\Services\VoucherBatchProgress;
use App\Modules\Wallet\Services\VoucherBatchProgressStore;
use App\Modules\Wallet\Services\VoucherBatchService;
use App\Modules\Wallet\Services\VoucherBatchStatus;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Generates one voucher batch in the worker and reports progress to the
 * cache. Retrying is safe: VoucherBatchService::generate() is idempotent
 * per request id and atomic.
 */
class GenerateVoucherBatch implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(
        public int $tenantId,
        public int $resellerUserId,
        public int $hotspotProfileId,
        public int $qty,
        public string $requestId,
    ) {}

    public function handle(VoucherBatchService $service, VoucherBatchProgressStore $progress, TenantContext $tenantContext): void
    {
        $report = fn (VoucherBatchStatus $status, int $generated, ?int $batchId = null, ?string $error = null) => $progress->save(
            new VoucherBatchProgress($this->requestId, $status, $generated, $this->qty, $batchId, $error),
        );

        $report(VoucherBatchStatus::Processing, 0);

        try {
            $result = $tenantContext->run($this->tenantId, fn () => $service->generate(
                $this->resellerUserId, $this->hotspotProfileId, $this->qty, $this->requestId,
                fn (int $generated) => $report(VoucherBatchStatus::Processing, $generated),
            ));
        } catch (InsufficientBalanceException|VoucherBatchException $exception) {
            // Retrying gives the same answer; report it and stop.
            $report(VoucherBatchStatus::Failed, 0, error: $exception->getMessage());

            return;
        }

        $report(VoucherBatchStatus::Done, $result->qty, $result->batchId);
    }

    public function failed(?Throwable $exception): void
    {
        app(VoucherBatchProgressStore::class)->save(new VoucherBatchProgress(
            $this->requestId, VoucherBatchStatus::Failed, 0, $this->qty, null,
            'Pembuatan voucher gagal. Tidak ada voucher dibuat dan saldo tidak dipotong.',
        ));
    }
}
