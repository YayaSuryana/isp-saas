<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Core\Models\Tenant;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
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
            'internet_service_id' => fn (array $attributes) => InternetService::factory()->state(['tenant_id' => $attributes['tenant_id'], 'customer_id' => $attributes['customer_id']]),
            'invoice_number' => fake()->unique()->numerify('INV-######'),
            'period_month' => 1,
            'period_year' => 2027,
            'period_start' => '2027-01-01',
            'period_end' => '2027-01-31',
            'subtotal' => 200000,
            'tax' => 22000,
            'discount' => 0,
            'penalty' => 0,
            'total' => 222000,
            'status' => 'unpaid',
            'due_date' => '2027-01-10',
        ];
    }
}
