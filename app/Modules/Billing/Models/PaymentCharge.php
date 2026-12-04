<?php

namespace App\Modules\Billing\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Billing\PaymentChargeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * status: pending, paid, expired (decision PRT-E).
 */
#[Fillable(['tenant_id', 'invoice_id', 'gateway', 'reference', 'amount', 'payment_url', 'status', 'expires_at'])]
#[UseFactory(PaymentChargeFactory::class)]
class PaymentCharge extends Model
{
    /** @use HasFactory<PaymentChargeFactory> */
    use BelongsToTenant, HasFactory;

    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const EXPIRED = 'expired';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }
}
