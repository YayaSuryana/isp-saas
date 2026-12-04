<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\PaymentCharge;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentCharge>
 */
class PaymentChargeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $reference = fake()->unique()->bothify('FAKE-########');

        return [
            'tenant_id' => Tenant::factory(),
            'invoice_id' => fn (array $attributes) => Invoice::factory()->state(['tenant_id' => $attributes['tenant_id']]),
            'gateway' => 'fake',
            'reference' => $reference,
            'amount' => 222000,
            'payment_url' => 'https://pay.fake.test/'.$reference,
            'status' => PaymentCharge::PENDING,
            'expires_at' => now()->addDay(),
        ];
    }
}
