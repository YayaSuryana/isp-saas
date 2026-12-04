<?php

namespace App\Modules\Helpdesk\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketAttachment;
use App\Modules\Helpdesk\Models\TicketReply;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Field form of a technician (S4.7): field status, note, and photos in one
 * transaction, written once per submission key.
 *
 * A phone on a bad connection may send the same form twice; both requests
 * carry the same key. The key is locked (advisory lock) and looked up
 * before anything is written, and the unique index on
 * (tenant_id, submission_key) backs it up, so the second request writes
 * nothing and gets the first reply back.
 *
 * Ticket changes go through TicketService (audit_logs, resolved_at); the
 * reply is recorded in audit_logs too, with its field status and photo
 * count.
 */
class FieldWork
{
    public const REPORTED = 'field_reported';

    public function __construct(
        private TicketService $tickets,
        private AuditTrail $audit,
    ) {}

    /**
     * @return array{reply: TicketReply, replayed: bool}
     */
    public function submit(Ticket $ticket, int $userId, FieldReport $report): array
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($ticket, $userId, $report, &$stored): array {
                DB::select('select pg_advisory_xact_lock(hashtext(?))', ["field-report:{$ticket->tenant_id}:{$report->submissionKey}"]);

                $existing = TicketReply::query()->where('submission_key', $report->submissionKey)->first();

                if ($existing !== null) {
                    return ['reply' => $existing, 'replayed' => true];
                }

                $this->tickets->update($ticket, [
                    'status' => $report->status->ticketStatus()->value,
                    'field_status' => $report->status->value,
                ]);

                $reply = TicketReply::query()->create([
                    'tenant_id' => $ticket->tenant_id, 'ticket_id' => $ticket->id, 'user_id' => $userId,
                    'message' => $report->note, 'is_internal' => $report->internal, 'submission_key' => $report->submissionKey,
                ]);

                foreach ($report->photos as $photo) {
                    $stored[] = $path = $this->storeFile($ticket, $photo);
                    $this->recordPhoto($ticket, $reply, $userId, $photo, $path);
                }

                $this->audit->action($reply, self::REPORTED, [
                    'ticket_id' => $ticket->id,
                    'field_status' => $report->status->value,
                    'is_internal' => $report->internal,
                    'photos' => count($stored),
                ]);

                return ['reply' => $reply, 'replayed' => false];
            });
        } catch (Throwable $exception) {
            Storage::disk(TicketAttachment::DISK)->delete($stored);

            throw $exception;
        }
    }

    private function storeFile(Ticket $ticket, UploadedFile $photo): string
    {
        $extension = match ($photo->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        return (string) $photo->storeAs("ticket-attachments/{$ticket->tenant_id}/{$ticket->id}", Str::uuid().'.'.$extension, TicketAttachment::DISK);
    }

    private function recordPhoto(Ticket $ticket, TicketReply $reply, int $userId, UploadedFile $photo, string $path): TicketAttachment
    {
        $size = @getimagesize($photo->getRealPath()) ?: [null, null];

        return TicketAttachment::query()->create([
            'tenant_id' => $ticket->tenant_id, 'ticket_id' => $ticket->id, 'ticket_reply_id' => $reply->id, 'user_id' => $userId,
            'path' => $path, 'mime' => (string) $photo->getMimeType(), 'size' => (int) $photo->getSize(),
            'width' => $size[0], 'height' => $size[1],
        ]);
    }
}
