<?php

namespace App\Modules\Network\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Network\RadReplyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'username', 'attribute', 'op', 'value'])]
#[Table('radreply', timestamps: false)]
#[UseFactory(RadReplyFactory::class)]
class RadReply extends Model
{
    /** @use HasFactory<RadReplyFactory> */
    use BelongsToTenant, HasFactory;
}
