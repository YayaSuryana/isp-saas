<?php

namespace App\Modules\Billing\Models;

use App\Shared\Tenancy\BelongsToBranch;
use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Billing\CashAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'branch_id', 'name', 'bank_name', 'account_number', 'balance', 'is_default', 'is_active'])]
#[UseFactory(CashAccountFactory::class)]
class CashAccount extends Model
{
    /** @use HasFactory<CashAccountFactory> */
    use BelongsToBranch, BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<CashTransaction, $this>
     */
    public function cashTransactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }
}
