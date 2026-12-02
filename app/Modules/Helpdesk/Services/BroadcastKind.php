<?php

namespace App\Modules\Helpdesk\Services;

enum BroadcastKind: string
{
    case GamasDown = 'gamas_down';
    case GamasRecovered = 'gamas_recovered';
    case BillingReminder = 'billing_reminder';

    public function label(): string
    {
        return match ($this) {
            self::GamasDown => 'Pemberitahuan gangguan',
            self::GamasRecovered => 'Pemberitahuan pulih',
            self::BillingReminder => 'Pengingat tagihan',
        };
    }
}
