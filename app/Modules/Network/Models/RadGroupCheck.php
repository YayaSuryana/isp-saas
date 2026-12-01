<?php

namespace App\Modules\Network\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Network\RadGroupCheckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'groupname', 'attribute', 'op', 'value'])]
#[Table('radgroupcheck', timestamps: false)]
#[UseFactory(RadGroupCheckFactory::class)]
class RadGroupCheck extends Model
{
    /** @use HasFactory<RadGroupCheckFactory> */
    use BelongsToTenant, HasFactory;
}
