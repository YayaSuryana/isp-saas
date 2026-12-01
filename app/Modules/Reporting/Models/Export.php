<?php

namespace App\Modules\Reporting\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Reporting\ExportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'user_id', 'type', 'filters', 'status', 'file_path', 'finished_at'])]
#[UseFactory(ExportFactory::class)]
class Export extends Model
{
    /** @use HasFactory<ExportFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'finished_at' => 'datetime',
        ];
    }
}
