<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Tenant;

/**
 * Resources limited by a tenant's plan (tenants.max_customers,
 * tenants.max_routers).
 */
enum PlanResource: string
{
    case Customers = 'customers';
    case Routers = 'routers';

    public function limitOf(Tenant $tenant): int
    {
        return match ($this) {
            self::Customers => $tenant->max_customers,
            self::Routers => $tenant->max_routers,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Customers => 'pelanggan',
            self::Routers => 'router',
        };
    }
}
