<?php

namespace App\Modules\Network\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Network\RadGroupReplyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'groupname', 'attribute', 'op', 'value'])]
#[Table('radgroupreply', timestamps: false)]
#[UseFactory(RadGroupReplyFactory::class)]
class RadGroupReply extends Model
{
    /** @use HasFactory<RadGroupReplyFactory> */
    use BelongsToTenant, HasFactory;
}
