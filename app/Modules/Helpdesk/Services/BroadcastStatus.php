<?php

namespace App\Modules\Helpdesk\Services;

enum BroadcastStatus: string
{
    /** Recipients are being listed (GAMAS). */
    case Preparing = 'preparing';
    case Sending = 'sending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Preparing => 'Menyiapkan',
            self::Sending => 'Mengirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isRunning(): bool
    {
        return $this === self::Preparing || $this === self::Sending;
    }
}
