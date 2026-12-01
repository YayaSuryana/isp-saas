<?php

namespace App\Modules\Wallet\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Wallet\VoucherFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'batch_id', 'username', 'password', 'status', 'used_at'])]
#[Hidden(['password'])]
#[UseFactory(VoucherFactory::class)]
class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<VoucherBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(VoucherBatch::class, 'batch_id');
    }
}
