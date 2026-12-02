<?php

namespace App\Modules\Wallet\Services;

/**
 * Values of wallet_transactions.type (decision WLT-B). Amounts are always
 * positive; the type gives the direction.
 */
enum WalletTransactionType: string
{
    case Credit = 'credit';
    case Debit = 'debit';
}
