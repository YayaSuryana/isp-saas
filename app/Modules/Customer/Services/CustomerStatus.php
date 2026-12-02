<?php

namespace App\Modules\Customer\Services;

/**
 * Values of customers.status (decision DEMO-A, S2.7). Internet services use
 * the same values (DEMO-G).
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
}
