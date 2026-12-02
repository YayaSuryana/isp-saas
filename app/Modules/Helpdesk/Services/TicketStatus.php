<?php

namespace App\Modules\Helpdesk\Services;

/**
 * As in the screenshots: Open, In Progress, Selesai.
 */
enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::Resolved => 'Selesai',
        };
    }

    public function tone(): ?string
    {
        return match ($this) {
            self::Open => 'warning',
            self::InProgress => 'info',
            self::Resolved => 'success',
        };
    }
}
