<?php

namespace App\Modules\Billing\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Billing\ReminderRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The daily payment-reminder run of one tenant on one local date.
 */
#[UseFactory(ReminderRunFactory::class)]
#[Fillable(['tenant_id', 'run_date'])]
class ReminderRun extends Model
{
    /** @use HasFactory<ReminderRunFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['run_date' => 'date'];
    }
}
