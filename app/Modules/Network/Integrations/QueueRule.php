<?php

namespace App\Modules\Network\Integrations;

use InvalidArgumentException;

/**
 * A simple queue: bandwidth limit for one target.
 * maxLimit uses the RouterOS form upload/download, e.g. "20M/20M".
 */
final readonly class QueueRule
{
    public function __construct(
        public string $name,
        public string $target,
        public string $maxLimit,
    ) {
        if (trim($name) === '' || trim($target) === '') {
            throw new InvalidArgumentException('Nama dan target queue wajib diisi.');
        }

        if (preg_match('/^\d+[kKmMgG]?\/\d+[kKmMgG]?$/', $maxLimit) !== 1) {
            throw new InvalidArgumentException("Batas queue \"{$maxLimit}\" tidak valid. Contoh: 20M/20M.");
        }
    }
}
