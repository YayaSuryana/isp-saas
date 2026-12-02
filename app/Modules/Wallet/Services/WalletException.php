<?php

namespace App\Modules\Wallet\Services;

use RuntimeException;

/**
 * Base of the wallet errors other modules may catch.
 */
class WalletException extends RuntimeException
{
    protected static function rupiah(string $amount): string
    {
        return 'Rp'.number_format((float) $amount, 2, ',', '.');
    }
}
