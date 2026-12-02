<?php

namespace App\Modules\Helpdesk\Services;

/**
 * As in teknisi-taskboard.png: Critical, High, Normal.
 */
enum TicketPriority: string
{
    case Critical = 'critical';
    case High = 'high';
    case Normal = 'normal';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'Critical',
            self::High => 'High',
            self::Normal => 'Normal',
        };
    }

    public function tone(): ?string
    {
        return match ($this) {
            self::Critical => 'danger',
            self::High => 'info',
            self::Normal => null,
        };
    }
}
