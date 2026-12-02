<?php

namespace App\Modules\Wallet\Services;

use Illuminate\Contracts\Cache\Repository;

/**
 * Batch progress in the cache (Redis in Docker), outside the database
 * transaction, so it is visible while the transaction is still open.
 * Entries expire after a day.
 */
class VoucherBatchProgressStore
{
    private const TTL_SECONDS = 86400;

    public function __construct(private Repository $cache) {}

    public function save(VoucherBatchProgress $progress): void
    {
        $this->cache->put($this->key($progress->requestId), $progress->toArray(), self::TTL_SECONDS);
    }

    public function find(string $requestId): ?VoucherBatchProgress
    {
        $data = $this->cache->get($this->key($requestId));

        if (! is_array($data)) {
            return null;
        }

        return new VoucherBatchProgress(
            $requestId,
            VoucherBatchStatus::from($data['status']),
            (int) $data['generated'],
            (int) $data['total'],
            $data['batch_id'] === null ? null : (int) $data['batch_id'],
            $data['error'],
        );
    }

    private function key(string $requestId): string
    {
        return 'voucher-batch:'.$requestId;
    }
}
