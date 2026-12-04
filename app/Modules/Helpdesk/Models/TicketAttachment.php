<?php

namespace App\Modules\Helpdesk\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Helpdesk\TicketAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A photo of field work (S4.7), stored on the private local disk.
 */
#[Fillable(['tenant_id', 'ticket_id', 'ticket_reply_id', 'user_id', 'path', 'mime', 'size', 'width', 'height'])]
#[UseFactory(TicketAttachmentFactory::class)]
class TicketAttachment extends Model
{
    /** @use HasFactory<TicketAttachmentFactory> */
    use BelongsToTenant, HasFactory;

    public const DISK = 'local';

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
