<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * User facts other modules need without reading Core models: display names
 * (wallet owners) and whether someone is limited to their own reseller data
 * (docs/rbac.md: Reseller only sees its own wallet and vouchers).
 */
class UserDirectory
{
    /**
     * @param  list<int>  $userIds
     * @return array<int, array{name: string, email: string}> user id => name and email (active tenant)
     */
    public function profiles(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return User::query()->whereKey($userIds)->get(['id', 'name', 'email'])
            ->mapWithKeys(fn (User $user): array => [$user->id => ['name' => $user->name, 'email' => $user->email]])
            ->all();
    }

    /**
     * Active Teknisi of the active tenant, for ticket assignment: those of
     * the branch and those without a branch (R1).
     *
     * @return array<int, string> user id => name, by name
     */
    public function technicians(?int $branchId = null): array
    {
        return User::role(SystemRole::Teknisi->value)
            ->where('is_active', true)
            ->when($branchId !== null, fn ($query) => $query->where(fn ($query) => $query->where('branch_id', $branchId)->orWhereNull('branch_id')))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Subquery of the ids of the users of the active tenant bound to the
     * branch, e.g. reseller wallets of one branch.
     */
    public function idsInBranch(int $branchId): Builder
    {
        return DB::table('users')->select('id')->where('tenant_id', app(TenantContext::class)->id())->where('branch_id', $branchId);
    }

    /**
     * Branch of a user of the active tenant, or null (no branch, or not
     * found), e.g. to run a queued export in the scope of whoever asked.
     */
    public function branchOf(int $userId): ?int
    {
        $branch = DB::table('users')->where('tenant_id', app(TenantContext::class)->id())->where('id', $userId)->value('branch_id');

        return $branch === null ? null : (int) $branch;
    }

    public function isReseller(Authenticatable $user): bool
    {
        return $user instanceof User && $user->hasRole(SystemRole::Reseller->value);
    }
}
