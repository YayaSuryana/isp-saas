<?php

namespace App\Modules\Helpdesk\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Helpdesk\TicketCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'name', 'description'])]
#[UseFactory(TicketCategoryFactory::class)]
class TicketCategory extends Model
{
    /** @use HasFactory<TicketCategoryFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'category_id');
    }
}
