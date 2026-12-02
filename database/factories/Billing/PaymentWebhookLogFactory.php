<?php

namespace Database\Factories\Billing;

use App\Modules\Billing\Models\PaymentWebhookLog;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentWebhookLog>
 */
class PaymentWebhookLogFactory extends Factory
{
    protected $model = PaymentWebhookLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'gateway' => 'fake',
            'reference_number' => fake()->unique()->numerify('FAKE-######'),
            'signature_valid' => true,
            'http_status' => 200,
            'payload' => '{"status":"pending"}',
            'headers' => ['content-type' => ['application/json']],
            'result' => PaymentWebhookLog::IGNORED,
        ];
    }
}
