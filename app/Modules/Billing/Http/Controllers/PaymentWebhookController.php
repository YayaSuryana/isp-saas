<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Integrations\PaymentGateway;
use App\Modules\Billing\Integrations\PaymentStatus;
use App\Modules\Billing\Models\PaymentWebhookLog;
use App\Modules\Billing\Services\PaymentException;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Billing\Support\CardDataRedactor;
use App\Modules\Core\Services\TenantDirectory;
use App\Shared\Integrations\RejectedException;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * POST /api/billing/webhooks/{gateway}/{tenant} (decisions PAY-D to PAY-F).
 *
 * One URL per tenant, because invoice numbers are unique per tenant only and
 * every ISP has its own gateway account. Every request is written to
 * payment_webhook_logs (without card data) whatever the outcome:
 * - bad signature: 401;
 * - unreadable payload or unknown invoice: 422 (the gateway retries, the
 *   log shows why);
 * - not "paid" (pending, expired, failed): 200, nothing recorded;
 * - paid: payment recorded once per (gateway, reference); a repeat is 200.
 */
class PaymentWebhookController
{
    private const DROPPED_HEADERS = ['authorization', 'proxy-authorization', 'cookie', 'set-cookie'];

    public function __invoke(Request $request, string $gateway, int $tenant, PaymentGateway $driver, PaymentService $payments, TenantContext $tenantContext, TenantDirectory $tenants): JsonResponse
    {
        if ($gateway !== $driver->name() || ! $tenants->exists($tenant)) {
            abort(404);
        }

        $payload = $request->getContent();
        $headers = $request->headers->all();
        $log = ['gateway' => $gateway, 'reference_number' => null, 'signature_valid' => false, 'payment_id' => null, 'error' => null];

        [$status, $result, $message] = $tenantContext->run($tenant, function () use ($driver, $payments, $payload, $headers, &$log): array {
            if (! $driver->verifyWebhookSignature($payload, $headers)) {
                return [401, PaymentWebhookLog::REJECTED, 'Tanda tangan webhook tidak valid.'];
            }
            $log['signature_valid'] = true;

            try {
                $notification = $driver->parseWebhook($payload, $headers);
            } catch (RejectedException $exception) {
                return [422, PaymentWebhookLog::ERROR, $exception->getMessage()];
            }
            $log['reference_number'] = mb_substr($notification->reference, 0, 100);

            if ($notification->status !== PaymentStatus::Paid) {
                return [200, PaymentWebhookLog::IGNORED, "Status {$notification->status->value}: tidak ada pembayaran yang dicatat."];
            }

            try {
                $decoded = json_decode($payload, true);
                $outcome = $payments->recordGateway($notification, is_array($decoded) ? CardDataRedactor::array($decoded) : ['raw' => CardDataRedactor::payload($payload)]);
            } catch (PaymentException $exception) {
                return [422, PaymentWebhookLog::ERROR, $exception->getMessage()];
            }
            $log['payment_id'] = $outcome->paymentId;

            return $outcome->duplicate
                ? [200, PaymentWebhookLog::DUPLICATE, 'Pembayaran ini sudah tercatat.']
                : [200, PaymentWebhookLog::RECORDED, 'Pembayaran dicatat.'];
        });

        $this->writeLog($tenantContext, $tenant, $payload, $headers, $status, $result, $message, $log);

        return response()->json(['message' => $message], $status);
    }

    /**
     * @param  array<string, list<string|null>>  $headers
     * @param  array{gateway: string, reference_number: ?string, signature_valid: bool, payment_id: ?int, error: ?string}  $log
     */
    private function writeLog(TenantContext $tenantContext, int $tenant, string $payload, array $headers, int $status, string $result, string $message, array $log): void
    {
        try {
            $tenantContext->run($tenant, fn () => PaymentWebhookLog::query()->create([
                ...$log,
                'http_status' => $status,
                'payload' => CardDataRedactor::payload($payload),
                'headers' => array_diff_key($headers, array_flip(self::DROPPED_HEADERS)),
                'result' => $result,
                'error' => in_array($result, [PaymentWebhookLog::RECORDED, PaymentWebhookLog::DUPLICATE], true) ? null : $message,
            ]));
        } catch (Throwable $exception) {
            Log::error('Log webhook pembayaran gagal ditulis.', ['tenant_id' => $tenant, 'error' => $exception->getMessage()]);
        }
    }
}
