<?php

namespace App\Modules\Billing\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Billing\PaymentWebhookLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One received payment webhook (append-only; see the migration).
 */
#[UseFactory(PaymentWebhookLogFactory::class)]
#[Fillable(['tenant_id', 'gateway', 'reference_number', 'signature_valid', 'http_status', 'payload', 'headers', 'result', 'payment_id', 'error'])]
class PaymentWebhookLog extends Model
{
    /** @use HasFactory<PaymentWebhookLogFactory> */
    use BelongsToTenant, HasFactory;

    public const UPDATED_AT = null;

    public const RECORDED = 'recorded';

    public const DUPLICATE = 'duplicate';

    public const IGNORED = 'ignored';

    public const REJECTED = 'rejected';

    public const ERROR = 'error';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['signature_valid' => 'boolean', 'headers' => 'array'];
    }
}
