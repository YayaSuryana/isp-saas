<?php

namespace Database\Factories\Device;

use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\Customer;
use App\Modules\Device\Models\AcsDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcsDevice>
 */
class AcsDeviceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'customer_id' => fn (array $attributes) => Customer::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'genieacs_id' => fake()->unique()->bothify('00259E-HG8245H-##########'),
            'serial_number' => strtoupper(fake()->bothify('HWTC########')),
            'mac_address' => fake()->macAddress(),
            'vendor' => 'Huawei',
            'product_class' => 'HG8245H',
            'software_version' => 'V3R017C10S126',
            'last_inform_at' => now(),
        ];
    }
}
