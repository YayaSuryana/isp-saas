<?php

namespace App\Modules\Wallet\Services;

final readonly class VoucherBatchProgress
{
    public function __construct(
        public string $requestId,
        public VoucherBatchStatus $status,
        public int $generated,
        public int $total,
        public ?int $batchId = null,
        public ?string $error = null,
    ) {}

    public function percent(): int
    {
        return $this->total === 0 ? 0 : intdiv($this->generated * 100, $this->total);
    }

    /**
     * @return array{status: string, generated: int, total: int, batch_id: ?int, error: ?string}
     */
    public function toArray(): array
    {
        return ['status' => $this->status->value, 'generated' => $this->generated, 'total' => $this->total, 'batch_id' => $this->batchId, 'error' => $this->error];
    }
}
