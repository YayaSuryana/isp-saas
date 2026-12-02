<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\ReminderService;
use Illuminate\Console\Command;

/**
 * Daily payment reminders. The scheduler runs this every 15 minutes; each
 * tenant runs once per local day after billing.reminder_time (NTF-F).
 */
class BillingRemindCommand extends Command
{
    protected $signature = 'billing:remind
        {--tenant=* : Hanya tenant dengan ID ini}
        {--force : Jalankan sekarang, walau belum jamnya atau sudah jalan hari ini}';

    protected $description = 'Kirim pengingat WhatsApp untuk tagihan yang segera jatuh tempo';

    public function handle(ReminderService $reminders): int
    {
        $tenantIds = $this->option('tenant') === [] ? null : array_map('intval', $this->option('tenant'));
        $queued = $reminders->runDue(now(), $tenantIds, (bool) $this->option('force'));

        $this->line($queued === []
            ? 'Tidak ada tenant yang dijalankan: belum jam pengingatnya atau sudah jalan hari ini. Pakai --force untuk menjalankan ulang.'
            : 'Pengingat diantrekan untuk tenant '.implode(', ', $queued).'.');

        return self::SUCCESS;
    }
}
