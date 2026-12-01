<?php

namespace Database\Factories\Customer;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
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
            'code' => fake()->unique()->numerify('CUST-#####'),
            'branch_id' => fn (array $attributes) => Branch::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'area_id' => fn (array $attributes) => Area::factory()->state(['tenant_id' => $attributes['tenant_id'], 'branch_id' => $attributes['branch_id']]),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->streetAddress(),
            'identity_type' => 'ktp',
            'identity_number' => fake()->numerify('################'),
            'status' => 'active',
        ];
    }
}
