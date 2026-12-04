<?php

namespace App\Modules\Helpdesk\Models;

use App\Shared\Tenancy\BelongsToBranch;
use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Helpdesk\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'code', 'branch_id', 'customer_id', 'category_id', 'gamas_id', 'assigned_to', 'subject', 'description', 'priority', 'status', 'field_status', 'due_at', 'resolved_at'])]
#[UseFactory(TicketFactory::class)]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use BelongsToBranch, BelongsToTenant, HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TicketCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    /**
     * @return HasMany<TicketReply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class);
    }
}
