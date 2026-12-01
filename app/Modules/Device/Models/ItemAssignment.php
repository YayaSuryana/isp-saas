<?php

namespace App\Modules\Device\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Device\ItemAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'inventory_item_id', 'internet_service_id', 'assigned_at', 'returned_at', 'notes'])]
#[UseFactory(ItemAssignmentFactory::class)]
class ItemAssignment extends Model
{
    /** @use HasFactory<ItemAssignmentFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
