<?php

namespace App\Modules\Billing\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Billing\IsolationRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The daily auto-isolation run of one tenant on one local date.
 */
#[UseFactory(IsolationRunFactory::class)]
#[Fillable(['tenant_id', 'run_date', 'isolations_queued', 'restorations_queued'])]
class IsolationRun extends Model
{
    /** @use HasFactory<IsolationRunFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['run_date' => 'date'];
    }
}
