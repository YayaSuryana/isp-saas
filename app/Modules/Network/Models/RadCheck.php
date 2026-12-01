<?php

namespace App\Modules\Network\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Network\RadCheckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'username', 'attribute', 'op', 'value'])]
#[Table('radcheck', timestamps: false)]
#[UseFactory(RadCheckFactory::class)]
class RadCheck extends Model
{
    /** @use HasFactory<RadCheckFactory> */
    use BelongsToTenant, HasFactory;
}
