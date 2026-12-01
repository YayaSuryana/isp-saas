<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'invoice_id' => fn (array $attributes) => Invoice::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'amount' => 222000,
            'payment_method' => 'cash',
            'gateway' => 'manual',
            'reference_number' => fake()->unique()->numerify('PAY-########'),
            'status' => 'paid',
            'paid_at' => now(),
        ];
    }
}
