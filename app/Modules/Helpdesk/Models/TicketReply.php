<?php

namespace App\Modules\Helpdesk\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Helpdesk\TicketReplyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'ticket_id', 'user_id', 'message', 'is_internal'])]
#[UseFactory(TicketReplyFactory::class)]
class TicketReply extends Model
{
    /** @use HasFactory<TicketReplyFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
