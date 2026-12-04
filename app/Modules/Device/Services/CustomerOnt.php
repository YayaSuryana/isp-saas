<?php

namespace App\Modules\Device\Services;

use DateTimeInterface;

/**
 * One ONT of a customer as other modules see it (S4.7 field screens).
 * Online and last inform come from the last sync unless a live check
 * replaced them.
 */
final readonly class CustomerOnt
{
    public function __construct(
        public int $id,
        public string $serialNumber,
        public ?string $vendor,
        public ?string $productClass,
        public bool $online,
        public ?DateTimeInterface $lastInformAt,
        public ?int $uptimeSeconds = null,
        public bool $live = false,
    ) {}
}
