<?php

namespace App\Modules\Billing\Integrations;

use App\Shared\Integrations\ConnectionFailedException;
use App\Shared\Integrations\RejectedException;
use App\Shared\Integrations\TimeoutException;

/**
 * Payment gateway such as Midtrans, Xendit, or Tripay (KAK Modul 6).
 * Contract in docs/integrasi.md, checked by PaymentGatewayContract.
 * Credentials are not part of the interface (decision INT-C).
 */
interface PaymentGateway
{
    /**
     * Name stored in payments.gateway, e.g. "midtrans".
     */
    public function name(): string;

    /**
     * Creates a payment for one invoice. Idempotent per invoice number:
     * calling again with the same invoice returns the same charge, so a
     * retry after a timeout never creates two payments.
     *
     * @throws RejectedException when the gateway refuses the request
     * @throws ConnectionFailedException|TimeoutException
     */
    public function createCharge(ChargeRequest $request): Charge;

    /**
     * True when the webhook was signed by the gateway. Header names are
     * matched case-insensitively.
     *
     * @param  array<string, string|list<string>>  $headers
     */
    public function verifyWebhookSignature(string $payload, array $headers): bool;

    /**
     * Reads a webhook into a PaymentNotification (decision INT-B).
     *
     * @param  array<string, string|list<string>>  $headers
     *
     * @throws RejectedException when the signature is wrong or the payload unreadable
     */
    public function parseWebhook(string $payload, array $headers): PaymentNotification;
}
