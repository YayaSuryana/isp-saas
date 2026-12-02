<?php

namespace App\Modules\Wallet\Services;

use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Read access to vouchers for RADIUS provisioning (Network). Runs in the
 * active tenant: rows are filtered on the tenant explicitly because the
 * query joins tables without models.
 */
class VoucherDirectory
{
    public function __construct(private TenantContext $tenantContext) {}

    /**
     * @return list<VoucherRecord>
     */
    public function forBatch(int $batchId): array
    {
        return $this->query()->where('v.batch_id', $batchId)->get()->map($this->record(...))->all();
    }

    /**
     * @return iterable<VoucherRecord>
     */
    public function all(): iterable
    {
        foreach ($this->query()->orderBy('v.id')->cursor() as $row) {
            yield $this->record($row);
        }
    }

    private function query(): Builder
    {
        return DB::table('vouchers as v')
            ->join('voucher_batches as b', 'b.id', '=', 'v.batch_id')
            ->join('hotspot_profiles as p', 'p.id', '=', 'b.hotspot_profile_id')
            ->where('v.tenant_id', $this->tenantContext->id())
            ->select(['v.tenant_id', 'v.username', 'v.password', 'v.status', 'p.id as profile_id', 'p.name as profile_name', 'p.rate_limit', 'p.shared_users']);
    }

    private function record(object $row): VoucherRecord
    {
        return new VoucherRecord(
            (int) $row->tenant_id, $row->username, $row->password, VoucherStatus::from($row->status),
            (int) $row->profile_id, $row->profile_name, $row->rate_limit, (int) $row->shared_users,
        );
    }
}
