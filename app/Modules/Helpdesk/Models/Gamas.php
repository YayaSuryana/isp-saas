<?php

namespace App\Modules\Helpdesk\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Helpdesk\GamasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'area_id', 'title', 'description', 'status', 'start_time', 'estimated_resolve_time', 'resolved_at'])]
#[Table('gamas')]
#[UseFactory(GamasFactory::class)]
class Gamas extends Model
{
    /** @use HasFactory<GamasFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'estimated_resolve_time' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<NotificationLog, $this>
     */
    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }
}
