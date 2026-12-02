<?php

namespace App\Modules\Wallet\Services;

use LogicException;

/**
 * Thrown by WalletTransaction on update or delete. Corrections are new
 * rows in the opposite direction (docs/schema.md, wallet_transactions).
 */
class LedgerIsAppendOnlyException extends LogicException
{
    public static function forOperation(string $operation): self
    {
        return new self("wallet_transactions hanya boleh ditambah; {$operation} tidak diizinkan. Koreksi ditulis sebagai baris baru berlawanan arah.");
    }
}
