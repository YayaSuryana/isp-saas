<?php

namespace App\Modules\Device\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Device\AcsDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'customer_id', 'internet_service_id', 'genieacs_id', 'serial_number', 'mac_address', 'vendor', 'product_class', 'software_version', 'last_inform_at'])]
#[UseFactory(AcsDeviceFactory::class)]
class AcsDevice extends Model
{
    /** @use HasFactory<AcsDeviceFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_inform_at' => 'datetime',
        ];
    }
}
