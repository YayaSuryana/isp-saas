<?php

namespace App\Modules\Network\Console;

use App\Modules\Wallet\Services\VoucherCredentials;
use App\Modules\Wallet\Services\VoucherLifecycle;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Marks vouchers as used from their first session in radacct (decision
 * VCR-A). Looks at sessions of the last 7 days; vouchers already marked are
 * left alone. Scheduled every minute.
 */
class MarkVouchersUsedCommand extends Command
{
    protected $signature = 'radius:mark-vouchers-used';

    protected $description = 'Tandai voucher yang sudah login (dari radacct) sebagai dipakai';

    public function handle(VoucherLifecycle $lifecycle): int
    {
        $pattern = trim(VoucherCredentials::USERNAME_PATTERN, '/');

        $firstSessions = DB::table('radacct')
            ->selectRaw('username, min(acctstarttime) as first_start')
            ->where('acctstarttime', '>=', now()->subDays(7))
            ->whereRaw('username ~ ?', [$pattern])
            ->groupBy('username')
            ->get();

        $marked = 0;

        foreach ($firstSessions as $session) {
            $marked += $lifecycle->markUsed($session->username, Carbon::parse($session->first_start)) ? 1 : 0;
        }

        $this->info("{$marked} voucher ditandai dipakai.");

        return self::SUCCESS;
    }
}
