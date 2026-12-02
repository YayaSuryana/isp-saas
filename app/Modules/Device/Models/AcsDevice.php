<?php

namespace App\Modules\Device\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Database\Factories\Device\AcsDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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

    /**
     * Devices that informed GenieACS more recently than this count as online
     * (decision ACS-D, same window as GenieAcsDriver).
     */
    public static function onlineSince(): Carbon
    {
        return now()->subMinutes((int) config('integrations.acs.genieacs.online_within_minutes', 10));
    }

    public function isOnline(): bool
    {
        return $this->last_inform_at !== null && $this->last_inform_at->greaterThanOrEqualTo(self::onlineSince());
    }
}
