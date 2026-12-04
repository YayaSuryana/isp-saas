<?php

namespace App\Modules\Billing\Integrations;

use App\Shared\Integrations\FakeBehaviour;
use App\Shared\Integrations\RejectedException;
use DateTimeImmutable;
use JsonException;

/**
 * In-memory PaymentGateway for development and tests. Webhooks are JSON
 * signed with HMAC-SHA256 in the X-Fake-Signature header; webhookFor()
 * builds one, as the gateway would send it.
 */
class FakePaymentGateway implements PaymentGateway
{
    use FakeBehaviour;

    public const SIGNATURE_HEADER = 'X-Fake-Signature';

    private const SECRET = 'fake-gateway-secret';

    /** @var array<string, Charge> invoice number => charge */
    private array $charges = [];

    private int $sequence = 0;

    public function name(): string
    {
        return 'fake';
    }

    /**
     * @return list<Charge>
     */
    public function charges(): array
    {
        return array_values($this->charges);
    }

    /**
     * A signed webhook for an existing charge.
     *
     * @return array{payload: string, headers: array<string, string>}
     */
    public function webhookFor(Charge $charge, PaymentStatus $status, ?DateTimeImmutable $paidAt = null): array
    {
        $payload = json_encode([
            'reference' => $charge->reference,
            'invoice_number' => $charge->invoiceNumber,
            'status' => $status->value,
            'amount' => $charge->amount,
            'paid_at' => $status === PaymentStatus::Paid ? ($paidAt ?? new DateTimeImmutable)->format(DATE_ATOM) : null,
        ], JSON_THROW_ON_ERROR);

        return ['payload' => $payload, 'headers' => [self::SIGNATURE_HEADER => hash_hmac('sha256', $payload, self::SECRET)]];
    }

    /**
     * Any JSON body signed like a real webhook, e.g. with extra fields a real
     * gateway sends (card data) or an amount that differs from the charge.
     *
     * @param  array<string, mixed>  $data
     * @return array{payload: string, headers: array<string, string>}
     */
    public function signedWebhook(array $data): array
    {
        $payload = (string) json_encode($data);

        return ['payload' => $payload, 'headers' => [self::SIGNATURE_HEADER => hash_hmac('sha256', $payload, self::SECRET)]];
    }

    public function createCharge(ChargeRequest $request): Charge
    {
        $this->record(__FUNCTION__, [$request]);

        $existing = $this->charges[$request->invoiceNumber] ?? null;

        if ($existing !== null) {
            if (bccomp($existing->amount, $request->amount, 2) !== 0) {
                throw new RejectedException("Invoice {$request->invoiceNumber} sudah punya tagihan dengan nominal berbeda.");
            }

            return $existing;
        }

        // The random part keeps references unique across requests: the
        // sequence starts again in every process (decision PRT-E).
        $reference = sprintf('FAKE-%06d-%s', ++$this->sequence, strtoupper(bin2hex(random_bytes(3))));

        return $this->charges[$request->invoiceNumber] = new Charge(
            $this->name(), $reference, $request->invoiceNumber, $request->amount,
            'https://pay.fake.test/'.$reference, $request->expiresAt,
        );
    }

    public function verifyWebhookSignature(string $payload, array $headers): bool
    {
        $this->record(__FUNCTION__, [$payload, $headers]);

        return $this->signatureMatches($payload, $headers);
    }

    public function parseWebhook(string $payload, array $headers): PaymentNotification
    {
        $this->record(__FUNCTION__, [$payload, $headers]);

        if (! $this->signatureMatches($payload, $headers)) {
            throw new RejectedException('Tanda tangan webhook tidak valid.');
        }

        try {
            $data = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
            $status = PaymentStatus::from((string) ($data['status'] ?? ''));
        } catch (JsonException|\ValueError $exception) {
            throw new RejectedException('Isi webhook tidak bisa dibaca.', previous: $exception);
        }

        return new PaymentNotification(
            $this->name(),
            (string) $data['reference'],
            (string) $data['invoice_number'],
            $status,
            Money::normalise((string) $data['amount']),
            isset($data['paid_at']) ? new DateTimeImmutable($data['paid_at']) : null,
        );
    }

    /**
     * @param  array<string, string|list<string>>  $headers
     */
    private function signatureMatches(string $payload, array $headers): bool
    {
        $signature = null;

        foreach ($headers as $name => $value) {
            if (strcasecmp($name, self::SIGNATURE_HEADER) === 0) {
                $signature = is_array($value) ? ($value[0] ?? null) : $value;
            }
        }

        return is_string($signature) && hash_equals(hash_hmac('sha256', $payload, self::SECRET), $signature);
    }
}
