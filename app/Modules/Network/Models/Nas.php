<?php

namespace App\Modules\Network\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Network\NasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'router_id', 'nasname', 'shortname', 'type', 'ports', 'secret', 'server', 'community', 'description', 'require_ma', 'limit_proxy_state'])]
#[Hidden(['secret'])]
#[Table('nas', timestamps: false)]
#[UseFactory(NasFactory::class)]
class Nas extends Model
{
    /** @use HasFactory<NasFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ports' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Router, $this>
     */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
