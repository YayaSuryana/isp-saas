<?php

namespace App\Modules\Network\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Network\RadUserGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'username', 'groupname', 'priority'])]
#[Table('radusergroup', timestamps: false)]
#[UseFactory(RadUserGroupFactory::class)]
class RadUserGroup extends Model
{
    /** @use HasFactory<RadUserGroupFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => 'integer',
        ];
    }
}
