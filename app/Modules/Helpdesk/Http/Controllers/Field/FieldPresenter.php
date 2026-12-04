<?php

namespace App\Modules\Helpdesk\Http\Controllers\Field;

use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Services\FieldStatus;
use App\Modules\Helpdesk\Services\TicketService;
use App\Modules\Helpdesk\Services\TicketStatus;
use Carbon\CarbonImmutable;
use DateTimeZone;

/**
 * Labels of the field screens (S4.7): SLA chip and status badge.
 */
final class FieldPresenter
{
    /**
     * "Sisa 01:15", "Lewat 00:20", or for a deadline after today "Besok 09.00"
     * / "8 Des 09.00". Null when resolved.
     *
     * @return array{label: string, tone: string, icon: string}|null
     */
    public static function sla(Ticket $ticket, DateTimeZone $timezone): ?array
    {
        $left = TicketService::secondsLeft($ticket);

        if ($left === null) {
            return null;
        }

        if ($left < 0) {
            return ['label' => 'Lewat '.TicketService::formatDuration($left), 'tone' => 'late', 'icon' => 'timer'];
        }

        $due = CarbonImmutable::instance($ticket->due_at)->setTimezone($timezone);
        $today = CarbonImmutable::now($timezone);

        if (! $due->isSameDay($today)) {
            $day = $due->isSameDay($today->addDay()) ? 'Besok' : $due->locale('id')->translatedFormat('j M');

            return ['label' => $day.' '.$due->format('H.i'), 'tone' => 'normal', 'icon' => 'schedule'];
        }

        return ['label' => 'Sisa '.TicketService::formatDuration($left), 'tone' => $left < 3600 ? 'urgent' : 'normal', 'icon' => 'timer'];
    }

    /**
     * The field status when the technician set one, else the ticket status.
     *
     * @return array{label: string, tone: ?string}
     */
    public static function status(Ticket $ticket): array
    {
        $field = FieldStatus::tryFrom((string) $ticket->field_status);
        $status = TicketStatus::from($ticket->status);

        if ($field !== null && $status !== TicketStatus::Open) {
            return ['label' => $field->label(), 'tone' => $field === FieldStatus::Done ? 'success' : 'info'];
        }

        return ['label' => $status->label(), 'tone' => $status === TicketStatus::Open ? null : $status->tone()];
    }

    public static function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        return mb_strtoupper(implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
    }

    /**
     * tel: and wa.me numbers from an Indonesian phone number, or null.
     *
     * @return array{tel: string, wa: string}|null
     */
    public static function phoneLinks(?string $phone): ?array
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '' || $digits === null) {
            return null;
        }

        $international = str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;

        return ['tel' => '+'.$international, 'wa' => $international];
    }
}
