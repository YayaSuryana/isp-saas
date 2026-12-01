<?php

namespace App\Modules\Wallet\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Wallet\WalletTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['tenant_id', 'code', 'wallet_id', 'type', 'amount', 'balance_after', 'description', 'reference_type', 'reference_id', 'idempotency_key', 'created_by'])]
#[UseFactory(WalletTransactionFactory::class)]
class WalletTransaction extends Model
{
    /** @use HasFactory<WalletTransactionFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'reference_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ResellerWallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(ResellerWallet::class, 'wallet_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
