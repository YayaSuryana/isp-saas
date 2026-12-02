<?php

namespace App\Modules\Core\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Core\SystemAlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An alert for the NOC (System Status). Open while resolved_at is empty.
 */
#[UseFactory(SystemAlertFactory::class)]
#[Fillable(['tenant_id', 'type', 'title', 'dedup_key', 'context', 'error', 'failed_job_uuid', 'occurrences', 'last_seen_at', 'resolved_at', 'resolved_by', 'resolution'])]
class SystemAlert extends Model
{
    /** @use HasFactory<SystemAlertFactory> */
    use BelongsToTenant, HasFactory;

    public const RETRIED = 'retried';

    public const DISMISSED = 'dismissed';

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['context' => 'array', 'last_seen_at' => 'datetime', 'resolved_at' => 'datetime'];
    }
}
