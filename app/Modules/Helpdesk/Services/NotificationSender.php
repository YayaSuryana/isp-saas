<?php

namespace App\Modules\Helpdesk\Services;

use App\Modules\Helpdesk\Integrations\MessageChannel;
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
    public function sendWhatsApp(int $tenantId, string $key, string $template, string $phone, string $body, ?int $customerId = null, ?int $invoiceId = null, ?string $loggedBody = null): bool
    {
        return $this->deliver($tenantId, $key, $template, MessageChannel::WhatsApp, fn (): OutgoingMessage => OutgoingMessage::whatsApp($phone, $body), $phone, $loggedBody ?? $body, $customerId, $invoiceId);
    }

    /**
     * Same as sendWhatsApp, by email.
     *
     * @throws IntegrationException when the provider fails (recorded as failed)
     */
    public function sendEmail(int $tenantId, string $key, string $template, string $address, string $subject, string $body, ?int $customerId = null, ?string $loggedBody = null): bool
    {
        return $this->deliver($tenantId, $key, $template, MessageChannel::Email, fn (): OutgoingMessage => OutgoingMessage::email($address, $subject, $body), $address, $loggedBody ?? $body, $customerId, null);
    }

    /**
     * $loggedBody is what notification_logs keeps; it differs from the sent
     * body when the message carries a secret, such as a reset link.
     *
     * @param  callable(): OutgoingMessage  $message
     */
    private function deliver(int $tenantId, string $key, string $template, MessageChannel $channel, callable $message, string $recipient, string $loggedBody, ?int $customerId, ?int $invoiceId): bool
    {
        return $this->tenantContext->run($tenantId, function () use ($key, $template, $channel, $message, $recipient, $loggedBody, $customerId, $invoiceId): bool {
            $log = NotificationLog::query()->where('dedup_key', $key)->first();

            if ($log?->status === self::SENT) {
                return false;
            }

            $log ??= NotificationLog::query()->create([
                'customer_id' => $customerId, 'invoice_id' => $invoiceId, 'dedup_key' => $key, 'channel' => $channel->value, 'template' => $template,
                'payload' => ['key' => $key, 'recipient' => $recipient, 'body' => $loggedBody], 'status' => self::PENDING, 'attempts' => 0,
            ]);

            try {
                $receipt = $this->driver->send($message());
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
