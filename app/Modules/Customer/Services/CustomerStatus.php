<?php

namespace App\Modules\Customer\Services;

/**
 * Values of customers.status and internet_services.status (decisions
 * DEMO-A, DEMO-G).
 */
enum CustomerStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Isolated = 'isolated';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Active => 'Aktif',
            self::Isolated => 'Isolir',
            self::Terminated => 'Berhenti',
        };
    }

    /**
     * Badge colour (x-isp.badge status).
     */
    public function tone(): ?string
    {
        return match ($this) {
            self::Pending => 'info',
            self::Active => 'success',
            self::Isolated => 'warning',
            self::Terminated => null,
        };
    }
}
