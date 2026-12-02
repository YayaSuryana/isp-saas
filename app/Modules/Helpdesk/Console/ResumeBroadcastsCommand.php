<?php

namespace App\Modules\Helpdesk\Console;

use App\Modules\Helpdesk\Services\BroadcastService;
use App\Modules\Helpdesk\Services\GamasService;
use Illuminate\Console\Command;

/**
 * Watchdog, every minute: restarts broadcasts whose next batch is late (a
 * lost job), finishes preparing GAMAS broadcasts, settles rows left in
 * "sending" by a worker that died (decision NTF-E).
 */
class ResumeBroadcastsCommand extends Command
{
    protected $signature = 'helpdesk:broadcasts-resume';

    protected $description = 'Lanjutkan siaran WhatsApp yang tertunda karena job hilang atau worker berhenti';

    public function handle(BroadcastService $broadcasts, GamasService $gamas): int
    {
        $result = $broadcasts->resumeStalled(now());
        $prepared = $gamas->resumePreparing(now());

        $this->line("{$result['resumed']} siaran dilanjutkan, {$prepared} disiapkan ulang, {$result['settled']} pesan ditandai tidak pasti.");

        return self::SUCCESS;
    }
}
