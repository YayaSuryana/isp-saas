<?php

namespace App\Modules\Helpdesk\Services;

use App\Modules\Helpdesk\Integrations\MessageDriver;
use App\Modules\Helpdesk\Integrations\OutgoingMessage;
use App\Modules\Helpdesk\Models\NotificationLog;
use App\Shared\Integrations\IntegrationException;
use App\Shared\Tenancy\TenantContext;

/**
 * Sends one message through MessageDriver and records it in
 * notification_logs, for other modules (e.g. the payment receipt from
 * Billing). MessageDriver is not idempotent, so a message is identified by
 * a key (notification_logs.dedup_key, unique per tenant): once a message
 * with that key was sent, sending it again does nothing (a retried job does
 * not message the customer twice). Many messages at once go through
 * BroadcastService instead.
 */
class NotificationSender
{
    public const PENDING = 'pending';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    public function __construct(
        private MessageDriver $driver,
        private TenantContext $tenantContext,
    ) {}

    /**
     * @return bool true when sent now, false when it had been sent before
     *
     * @throws IntegrationException when the provider fails (recorded as failed)
     */
    public function sendWhatsApp(int $tenantId, string $key, string $template, string $phone, string $body, ?int $customerId = null, ?int $invoiceId = null): bool
    {
        return $this->tenantContext->run($tenantId, function () use ($key, $template, $phone, $body, $customerId, $invoiceId): bool {
            $log = NotificationLog::query()->where('dedup_key', $key)->first();

            if ($log?->status === self::SENT) {
                return false;
            }

            $log ??= NotificationLog::query()->create([
                'customer_id' => $customerId, 'invoice_id' => $invoiceId, 'dedup_key' => $key, 'channel' => 'whatsapp', 'template' => $template,
                'payload' => ['key' => $key, 'recipient' => $phone, 'body' => $body], 'status' => self::PENDING, 'attempts' => 0,
            ]);

            try {
                $receipt = $this->driver->send(OutgoingMessage::whatsApp($phone, $body));
            } catch (IntegrationException $exception) {
                $log->update(['status' => self::FAILED, 'attempts' => $log->attempts + 1, 'error' => $exception->getMessage()]);

                throw $exception;
            }

            $log->update([
                'status' => self::SENT, 'attempts' => $log->attempts + 1, 'sent_at' => now(), 'error' => null,
                'payload' => [...$log->payload, 'provider_message_id' => $receipt->providerMessageId],
            ]);

            return true;
        });
    }
}
