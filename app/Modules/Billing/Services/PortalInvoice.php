<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Support\Rupiah;
use Carbon\CarbonImmutable;

/**
 * One invoice as the customer portal shows it. Amounts are decimal strings.
 */
final readonly class PortalInvoice
{
    public function __construct(
        public int $id,
        public string $number,
        public int $serviceId,
        public CarbonImmutable $periodStart,
        public CarbonImmutable $periodEnd,
        public string $subtotal,
        public string $tax,
        public string $discount,
        public string $penalty,
        public string $total,
        public string $outstanding,
        public InvoiceStatus $status,
        public CarbonImmutable $dueDate,
        public ?CarbonImmutable $paidAt,
        public bool $overdue,
    ) {}

    /**
     * "Rp329.000", for screens outside Billing.
     */
    public static function money(string $amount): string
    {
        return Rupiah::format($amount);
    }

    public function hasTax(): bool
    {
        return Rupiah::isPositive($this->tax);
    }

    public function isPayable(): bool
    {
        return $this->status === InvoiceStatus::Unpaid && Rupiah::isPositive($this->outstanding);
    }

    /**
     * Badge text and tone (x-isp badge colours).
     *
     * @return array{label: string, tone: string}
     */
    public function badge(): array
    {
        return match (true) {
            $this->status === InvoiceStatus::Paid => ['label' => 'Lunas', 'tone' => 'success'],
            $this->status === InvoiceStatus::Cancelled => ['label' => 'Dibatalkan', 'tone' => 'neutral'],
            $this->overdue => ['label' => 'Terlambat', 'tone' => 'danger'],
            default => ['label' => 'Belum dibayar', 'tone' => 'warning'],
        };
    }
}
