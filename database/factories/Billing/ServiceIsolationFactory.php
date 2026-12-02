<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\ServiceIsolation;
use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceIsolation>
 */
class ServiceIsolationFactory extends Factory
{
    protected $model = ServiceIsolation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'customer_id' => fn (array $attributes) => Customer::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'internet_service_id' => fn (array $attributes) => InternetService::factory()->state(['tenant_id' => $attributes['tenant_id'], 'customer_id' => $attributes['customer_id'], 'status' => 'isolated']),
            'invoice_ids' => [],
            'isolated_at' => now(),
        ];
    }
}
