<?php

namespace App\Modules\Helpdesk\Services;

/**
 * Field status set by the technician (S4.7). The ticket status follows it:
 * the first three keep the ticket In Progress, Selesai resolves it.
 */
enum FieldStatus: string
{
    case EnRoute = 'en_route';
    case OnSite = 'on_site';
    case Working = 'working';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::EnRoute => 'Berangkat',
            self::OnSite => 'Tiba di lokasi',
            self::Working => 'Mengerjakan',
            self::Done => 'Selesai',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::EnRoute => 'Menuju lokasi pelanggan.',
            self::OnSite => 'Sudah di rumah atau kantor pelanggan.',
            self::Working => 'Sedang memperbaiki atau memasang.',
            self::Done => 'Gangguan teratasi, tiket ditutup.',
        };
    }

    public function ticketStatus(): TicketStatus
    {
        return $this === self::Done ? TicketStatus::Resolved : TicketStatus::InProgress;
    }
}
