<?php

namespace App\Modules\Helpdesk\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Helpdesk\NotificationLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'customer_id', 'gamas_id', 'invoice_id', 'broadcast_id', 'dedup_key', 'channel', 'template', 'payload', 'status', 'attempts', 'sent_at', 'error'])]
#[UseFactory(NotificationLogFactory::class)]
class NotificationLog extends Model
{
    /** @use HasFactory<NotificationLogFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Gamas, $this>
     */
    public function gamas(): BelongsTo
    {
        return $this->belongsTo(Gamas::class);
    }
}
