<?php

namespace App\Modules\Gis\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Gis\PoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'code', 'name', 'location'])]
#[UseFactory(PoleFactory::class)]
class Pole extends Model
{
    /** @use HasFactory<PoleFactory> */
    use BelongsToTenant, HasFactory;
}
