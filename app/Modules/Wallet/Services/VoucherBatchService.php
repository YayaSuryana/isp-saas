<?php

namespace App\Modules\Wallet\Services;

use App\Modules\Customer\Services\ServiceUsernames;
use App\Modules\Wallet\Jobs\GenerateVoucherBatch;
use App\Modules\Wallet\Models\HotspotProfile;
use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\VoucherBatch;
use App\Modules\Wallet\Models\WalletTransaction;
use App\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Voucher batches for resellers (S3.3).
 *
 * request() validates, then queues GenerateVoucherBatch and returns a
 * request id for progress(). generate() is the job's work and runs in one
 * database transaction: the batch row, the wallet debit (WalletService,
 * which locks the wallet row until commit), and every voucher. Any failure
 * rolls everything back, so a batch either exists completely or not at all.
 *
 * Total price = qty × hotspot_profiles.reseller_price. The debit uses the
 * idempotency key "voucher-batch:{requestId}", so a retried job never
 * charges or creates twice.
 */
class VoucherBatchService
{
    public const MAX_QTY = 1000;

    private const CHUNK = 100;

    public function __construct(
        private WalletService $wallets,
        private VoucherCredentials $credentials,
        private VoucherBatchProgressStore $progressStore,
        private ServiceUsernames $serviceUsernames,
        private TenantContext $tenantContext,
    ) {}

    /**
     * @throws InvalidArgumentException|VoucherBatchException|InsufficientBalanceException
     */
    public function request(int $resellerUserId, int $hotspotProfileId, int $qty, ?string $requestId = null): string
    {
        $requestId = $this->validRequestId($requestId ?? (string) Str::uuid());
        $this->validQty($qty);

        $wallet = $this->walletOf($resellerUserId);
        $total = $this->totalPrice($this->profile($hotspotProfileId), $qty);
        $balance = (string) $wallet->getRawOriginal('balance');

        // Early answer for the user; generate() checks again under the lock.
        if (bccomp($balance, $total, 2) < 0) {
            throw new InsufficientBalanceException($wallet->id, $balance, $total);
        }

        $this->progressStore->save(new VoucherBatchProgress($requestId, VoucherBatchStatus::Queued, 0, $qty));

        GenerateVoucherBatch::dispatch($this->tenantContext->id(), $resellerUserId, $hotspotProfileId, $qty, $requestId);

        return $requestId;
    }

    public function progress(string $requestId): ?VoucherBatchProgress
    {
        return $this->progressStore->find($requestId);
    }

    /**
     * @param  (Closure(int $generated, int $total): void)|null  $onProgress
     *
     * @throws InvalidArgumentException|VoucherBatchException|InsufficientBalanceException
     */
    public function generate(int $resellerUserId, int $hotspotProfileId, int $qty, string $requestId, ?Closure $onProgress = null): VoucherBatchResult
    {
        $requestId = $this->validRequestId($requestId);
        $this->validQty($qty);
        $idempotencyKey = 'voucher-batch:'.$requestId;

        $earlier = $this->earlierResult($idempotencyKey);

        if ($earlier !== null) {
            return $earlier;
        }

        try {
            return DB::transaction(function () use ($resellerUserId, $hotspotProfileId, $qty, $idempotencyKey, $onProgress): VoucherBatchResult {
                $wallet = $this->walletOf($resellerUserId);
                $profile = $this->profile($hotspotProfileId);
                $total = $this->totalPrice($profile, $qty);

                $batch = VoucherBatch::query()->create([
                    'tenant_id' => $wallet->tenant_id,
                    'user_id' => $resellerUserId,
                    'hotspot_profile_id' => $profile->id,
                    'qty' => $qty,
                    'total_price' => $total,
                ]);

                $debit = $this->wallets->debit(
                    $wallet->id, $total, $idempotencyKey,
                    "Batch voucher {$profile->name} × {$qty}",
                    $batch->getMorphClass(), $batch->id, $resellerUserId,
                );

                if ($debit->replayed) {
                    // The same request committed meanwhile; drop this copy.
                    throw new DuplicateBatchRequest;
                }

                $this->insertVouchers($batch, $qty, $onProgress);

                VoucherBatchGenerated::dispatch($batch->tenant_id, $batch->id);

                return new VoucherBatchResult($batch->id, $qty, $total, $debit, replayed: false);
            });
        } catch (DuplicateBatchRequest) {
            return $this->earlierResult($idempotencyKey) ?? throw new RuntimeException('Batch voucher ganda tidak ditemukan.');
        }
    }

    /**
     * @param  (Closure(int, int): void)|null  $onProgress
     */
    private function insertVouchers(VoucherBatch $batch, int $qty, ?Closure $onProgress): void
    {
        $generated = 0;

        while ($generated < $qty) {
            $generated += $this->insertChunk($batch, min(self::CHUNK, $qty - $generated));

            if ($onProgress !== null) {
                $onProgress($generated, $qty);
            }
        }
    }

    /**
     * Inserts $count vouchers. Usernames taken by another voucher or by an
     * internet service are skipped and replaced, so the chunk always ends
     * with exactly $count rows.
     */
    private function insertChunk(VoucherBatch $batch, int $count): int
    {
        $inserted = 0;

        while ($inserted < $count) {
            $candidates = [];

            while (count($candidates) < $count - $inserted) {
                $candidates[$this->credentials->username()] = true;
            }

            $usernames = array_values(array_diff(array_keys($candidates), $this->serviceUsernames->taken(array_keys($candidates))));

            if ($usernames === []) {
                continue;
            }

            $now = now();
            $rows = [];
            $bindings = [];

            foreach ($usernames as $username) {
                $rows[] = '(?, ?, ?, ?, ?, ?, ?)';
                array_push($bindings, $batch->tenant_id, $batch->id, $username, $this->credentials->password(), VoucherStatus::Unused->value, $now, $now);
            }

            $created = DB::select(
                'insert into vouchers (tenant_id, batch_id, username, password, status, created_at, updated_at) values '
                .implode(', ', $rows).' on conflict (username) do nothing returning id',
                $bindings,
            );

            $inserted += count($created);
        }

        return $inserted;
    }

    private function earlierResult(string $idempotencyKey): ?VoucherBatchResult
    {
        $transaction = WalletTransaction::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($transaction === null) {
            return null;
        }

        $batch = VoucherBatch::query()->findOrFail($transaction->reference_id);

        return new VoucherBatchResult(
            $batch->id,
            $batch->qty,
            bcadd((string) $batch->getRawOriginal('total_price'), '0', 2),
            new WalletTransactionResult(
                $transaction->id, $transaction->code, $transaction->wallet_id, WalletTransactionType::Debit,
                bcadd((string) $transaction->getRawOriginal('amount'), '0', 2),
                bcadd((string) $transaction->getRawOriginal('balance_after'), '0', 2),
                $transaction->idempotency_key, true, $transaction->created_at->toDateTimeImmutable(),
            ),
            replayed: true,
        );
    }

    private function walletOf(int $resellerUserId): ResellerWallet
    {
        return ResellerWallet::query()->where('user_id', $resellerUserId)->first()
            ?? throw VoucherBatchException::resellerHasNoWallet($resellerUserId);
    }

    private function profile(int $hotspotProfileId): HotspotProfile
    {
        return HotspotProfile::query()->find($hotspotProfileId)
            ?? throw VoucherBatchException::profileNotFound($hotspotProfileId);
    }

    private function totalPrice(HotspotProfile $profile, int $qty): string
    {
        return bcmul((string) $profile->getRawOriginal('reseller_price'), (string) $qty, 2);
    }

    private function validQty(int $qty): void
    {
        if ($qty < 1 || $qty > self::MAX_QTY) {
            throw new InvalidArgumentException('Jumlah voucher harus 1 sampai '.self::MAX_QTY.'.');
        }
    }

    private function validRequestId(string $requestId): string
    {
        $requestId = trim($requestId);

        if ($requestId === '' || strlen($requestId) > 80) {
            throw new InvalidArgumentException('ID permintaan batch wajib diisi, paling banyak 80 karakter.');
        }

        return $requestId;
    }
}
