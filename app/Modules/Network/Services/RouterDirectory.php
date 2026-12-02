<?php

namespace App\Modules\Network\Services;

use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\RouterProfile;

/**
 * Routers and PPP profiles of the active tenant for other modules' forms
 * (internet services in Customer). The branch scope applies to routers.
 */
class RouterDirectory
{
    /**
     * @return list<array{id: int, name: string, branchId: int}>
     */
    public function routers(): array
    {
        return Router::query()->orderBy('name')->get(['id', 'name', 'branch_id'])
            ->map(fn (Router $router): array => ['id' => $router->id, 'name' => $router->name, 'branchId' => $router->branch_id])
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, routerId: int, rateLimit: ?string}>
     */
    public function profiles(): array
    {
        return RouterProfile::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'router_id', 'rate_limit'])
            ->map(fn (RouterProfile $profile): array => ['id' => $profile->id, 'name' => $profile->name, 'routerId' => $profile->router_id, 'rateLimit' => $profile->rate_limit])
            ->all();
    }

    public function routerInBranch(int $routerId, int $branchId): bool
    {
        return Router::query()->whereKey($routerId)->where('branch_id', $branchId)->exists();
    }

    public function profileOnRouter(int $profileId, int $routerId): bool
    {
        return RouterProfile::query()->whereKey($profileId)->where('router_id', $routerId)->where('is_active', true)->exists();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string> router id => name
     */
    public function routerNames(array $ids): array
    {
        return Router::query()->whereKey($ids)->pluck('name', 'id')->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string> profile id => name
     */
    public function profileNames(array $ids): array
    {
        return RouterProfile::query()->whereKey($ids)->pluck('name', 'id')->all();
    }
}
