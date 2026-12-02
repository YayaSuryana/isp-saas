<?php

namespace App\Modules\Wallet\Console;

use App\Modules\Wallet\Services\VoucherLifecycle;
use Illuminate\Console\Command;

/**
 * Marks used vouchers past their validity as expired. Scheduled every minute.
 */
class ExpireVouchersCommand extends Command
{
    protected $signature = 'vouchers:expire';

    protected $description = 'Tandai voucher yang masa berlakunya habis sebagai kedaluwarsa';

    public function handle(VoucherLifecycle $lifecycle): int
    {
        $count = $lifecycle->expireDue(now());

        $this->info("{$count} voucher kedaluwarsa.");

        return self::SUCCESS;
    }
}
