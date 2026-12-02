<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\SystemRole;
use Illuminate\Contracts\Auth\Authenticatable;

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

    public function isReseller(Authenticatable $user): bool
    {
        return $user instanceof User && $user->hasRole(SystemRole::Reseller->value);
    }
}
