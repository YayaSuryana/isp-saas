<?php

namespace App\Modules\Wallet\Services;

use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Status changes of vouchers (decision VCR-A): unused → used at first login,
 * used → expired once used_at + validity_minutes has passed. Unused vouchers
 * never expire.
 *
 * Works across tenants on the module's own tables: voucher usernames are
 * unique globally, and the callers (RADIUS sync in S3.4, the scheduler) run
 * without a tenant.
 */
class VoucherLifecycle
{
    /**
     * Records the first login. Later logins change nothing.
     *
     * @return bool true when the voucher went from unused to used
     */
    public function markUsed(string $username, DateTimeInterface $usedAt): bool
    {
        return DB::table('vouchers')
            ->where('username', $username)
            ->where('status', VoucherStatus::Unused->value)
            ->update(['status' => VoucherStatus::Used->value, 'used_at' => $usedAt, 'updated_at' => now()]) === 1;
    }

    /**
     * Expires due vouchers and announces them (VouchersExpired) so RADIUS
     * stops accepting them.
     *
     * @return int number of vouchers that became expired
     */
    public function expireDue(DateTimeInterface $now): int
    {
        $expired = array_map(fn (object $row): string => $row->username, DB::select(<<<'SQL'
            UPDATE vouchers AS v
            SET status = ?, updated_at = ?
            FROM voucher_batches AS b
            JOIN hotspot_profiles AS p ON p.id = b.hotspot_profile_id
            WHERE v.batch_id = b.id
              AND v.status = ?
              AND v.used_at + make_interval(mins => p.validity_minutes) <= ?
            RETURNING v.username
            SQL, [VoucherStatus::Expired->value, now(), VoucherStatus::Used->value, $now]));

        if ($expired !== []) {
            VouchersExpired::dispatch($expired);
        }

        return count($expired);
    }
}
