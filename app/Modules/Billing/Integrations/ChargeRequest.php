<?php

namespace App\Modules\Billing\Integrations;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class ChargeRequest
{
    public string $amount;

    public function __construct(
        public string $invoiceNumber,
        string $amount,
        public string $customerName,
        public DateTimeImmutable $expiresAt,
        public ?string $customerEmail = null,
        public ?string $customerPhone = null,
    ) {
        if (trim($invoiceNumber) === '' || trim($customerName) === '') {
            throw new InvalidArgumentException('Nomor invoice dan nama pelanggan wajib diisi.');
        }

        $this->amount = Money::positive($amount);
    }
}
