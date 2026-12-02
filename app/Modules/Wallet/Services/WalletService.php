<?php

namespace App\Modules\Wallet\Services;

use App\Modules\Wallet\Models\ResellerWallet;
use App\Modules\Wallet\Models\WalletTransaction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only way to change a reseller balance (docs/schema.md, KAK Modul 4).
 *
 * Each operation runs in one DB transaction that locks the wallet row
 * (lockForUpdate), checks the idempotency key, computes the new balance with
 * bcmath, saves it, and appends one ledger row with balance_after. Concurrent
 * operations on the same wallet therefore run one after another, and the
 * balance always equals the sum of the ledger. A debit never takes the
 * balance below zero; the CHECK constraint on reseller_wallets is the last
 * line of defence, not the mechanism.
 *
 * Runs in the active tenant (TenantContext); a wallet of another tenant is
 * not found.
 */
class WalletService
{
    /**
     * @throws WalletNotFoundException|IdempotencyConflictException
     */
    public function credit(
        int $walletId,
        string $amount,
        string $idempotencyKey,
        ?string $description = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $createdBy = null,
    ): WalletTransactionResult {
        return $this->apply(WalletTransactionType::Credit, $walletId, $amount, $idempotencyKey, $description, $referenceType, $referenceId, $createdBy);
    }

    /**
     * @throws InsufficientBalanceException|WalletNotFoundException|IdempotencyConflictException
     */
    public function debit(
        int $walletId,
        string $amount,
        string $idempotencyKey,
        ?string $description = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $createdBy = null,
    ): WalletTransactionResult {
        return $this->apply(WalletTransactionType::Debit, $walletId, $amount, $idempotencyKey, $description, $referenceType, $referenceId, $createdBy);
    }

    /**
     * @throws WalletNotFoundException
     */
    public function balance(int $walletId): string
    {
        $wallet = ResellerWallet::query()->find($walletId) ?? throw new WalletNotFoundException($walletId);

        return (string) $wallet->getRawOriginal('balance');
    }

    private function apply(
        WalletTransactionType $type,
        int $walletId,
        string $amount,
        string $idempotencyKey,
        ?string $description,
        ?string $referenceType,
        ?int $referenceId,
        ?int $createdBy,
    ): WalletTransactionResult {
        $amount = $this->validAmount($amount);
        $idempotencyKey = $this->validKey($idempotencyKey);

        try {
            return DB::transaction(function () use ($type, $walletId, $amount, $idempotencyKey, $description, $referenceType, $referenceId, $createdBy): WalletTransactionResult {
                $wallet = ResellerWallet::query()->whereKey($walletId)->lockForUpdate()->first()
                    ?? throw new WalletNotFoundException($walletId);

                $existing = WalletTransaction::query()->where('idempotency_key', $idempotencyKey)->first();

                if ($existing !== null) {
                    return $this->replay($existing, $type, $walletId, $amount);
                }

                $balance = (string) $wallet->getRawOriginal('balance');
                $balanceAfter = $type === WalletTransactionType::Credit
                    ? bcadd($balance, $amount, 2)
                    : bcsub($balance, $amount, 2);

                if (bccomp($balanceAfter, '0', 2) < 0) {
                    throw new InsufficientBalanceException($walletId, $balance, $amount);
                }

                $wallet->balance = $balanceAfter;
                $wallet->save();

                $transaction = WalletTransaction::query()->create([
                    'tenant_id' => $wallet->tenant_id,
                    'code' => $this->nextCode(),
                    'wallet_id' => $wallet->id,
                    'type' => $type->value,
                    'amount' => $amount,
                    'balance_after' => $balanceAfter,
                    'description' => $description,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'idempotency_key' => $idempotencyKey,
                    'created_by' => $createdBy,
                ]);

                return $this->result($transaction, replayed: false);
            });
        } catch (UniqueConstraintViolationException $exception) {
            // The key exists in another tenant (not visible here) or was
            // taken by a concurrent call on another wallet.
            if (str_contains($exception->getMessage(), 'idempotency_key')) {
                throw new IdempotencyConflictException($idempotencyKey);
            }

            throw $exception;
        }
    }

    private function replay(WalletTransaction $existing, WalletTransactionType $type, int $walletId, string $amount): WalletTransactionResult
    {
        $sameRequest = $existing->wallet_id === $walletId
            && $existing->type === $type->value
            && bccomp((string) $existing->getRawOriginal('amount'), $amount, 2) === 0;

        if (! $sameRequest) {
            throw new IdempotencyConflictException($existing->idempotency_key);
        }

        return $this->result($existing, replayed: true);
    }

    private function result(WalletTransaction $transaction, bool $replayed): WalletTransactionResult
    {
        return new WalletTransactionResult(
            $transaction->id,
            $transaction->code,
            $transaction->wallet_id,
            WalletTransactionType::from($transaction->type),
            bcadd((string) $transaction->getRawOriginal('amount'), '0', 2),
            bcadd((string) $transaction->getRawOriginal('balance_after'), '0', 2),
            $transaction->idempotency_key,
            $replayed,
            $transaction->created_at->toDateTimeImmutable(),
        );
    }

    private function nextCode(): string
    {
        return 'TRX-WLT-'.str_pad((string) DB::scalar("select nextval('wallet_transaction_code_seq')"), 6, '0', STR_PAD_LEFT);
    }

    private function validAmount(string $amount): string
    {
        if (preg_match('/^\d{1,13}(\.\d{1,2})?$/', $amount) !== 1 || bccomp($amount, '0', 2) <= 0) {
            throw new InvalidArgumentException("Nominal wallet \"{$amount}\" tidak valid: harus lebih dari nol dengan paling banyak dua desimal.");
        }

        return bcadd($amount, '0', 2);
    }

    private function validKey(string $idempotencyKey): string
    {
        $key = trim($idempotencyKey);

        if ($key === '' || strlen($key) > 100) {
            throw new InvalidArgumentException('Kunci idempotensi wajib diisi, paling banyak 100 karakter.');
        }

        return $key;
    }
}
