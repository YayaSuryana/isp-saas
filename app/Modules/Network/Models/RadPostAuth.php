<?php

namespace App\Modules\Network\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Network\RadPostAuthFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'username', 'pass', 'reply', 'calledstationid', 'callingstationid', 'authdate', 'class'])]
#[Hidden(['pass'])]
#[Table('radpostauth', timestamps: false)]
#[UseFactory(RadPostAuthFactory::class)]
class RadPostAuth extends Model
{
    /** @use HasFactory<RadPostAuthFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * FreeRADIUS writes these rows; the radius_fill_tenant_id trigger sets tenant_id.
     */
    public function tenantIdFilledByDatabase(): bool
    {
        return true;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'authdate' => 'datetime',
        ];
    }
}
