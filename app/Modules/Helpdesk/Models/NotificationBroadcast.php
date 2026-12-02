<?php

namespace App\Modules\Helpdesk\Models;

use App\Modules\Helpdesk\Services\BroadcastKind;
use App\Modules\Helpdesk\Services\BroadcastStatus;
use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Helpdesk\NotificationBroadcastFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A staged broadcast; its recipients are notification_logs rows.
 */
#[UseFactory(NotificationBroadcastFactory::class)]
#[Fillable(['tenant_id', 'kind', 'gamas_id', 'status', 'batch_size', 'batch_delay', 'jitter', 'max_attempts', 'batches_sent', 'next_batch_at', 'started_at', 'finished_at', 'cancelled_at', 'created_by', 'cancelled_by'])]
class NotificationBroadcast extends Model
{
    /** @use HasFactory<NotificationBroadcastFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => BroadcastKind::class,
            'status' => BroadcastStatus::class,
            'next_batch_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<NotificationLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(NotificationLog::class, 'broadcast_id');
    }
}
