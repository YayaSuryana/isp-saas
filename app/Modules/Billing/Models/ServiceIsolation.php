<?php

namespace App\Modules\Billing\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Billing\ServiceIsolationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An isolation made by the system for overdue invoices. Open while
 * restored_at is empty.
 */
#[UseFactory(ServiceIsolationFactory::class)]
#[Fillable(['tenant_id', 'internet_service_id', 'customer_id', 'invoice_ids', 'isolated_at', 'restored_at', 'restore_reason'])]
class ServiceIsolation extends Model
{
    /** @use HasFactory<ServiceIsolationFactory> */
    use BelongsToTenant, HasFactory;

    /** Restored after the last overdue invoice was paid. */
    public const PAID = 'paid';

    /** Restored by the daily run: nothing overdue any more (e.g. cancelled). */
    public const RECONCILED = 'reconcile';

    /** Staff restored the service by hand. */
    public const MANUAL = 'manual';

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('restored_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['invoice_ids' => 'array', 'isolated_at' => 'datetime', 'restored_at' => 'datetime'];
    }
}
