<?php

namespace App\Modules\Reporting\Console;

use App\Modules\Reporting\Services\ExportService;
use Illuminate\Console\Command;

/**
 * Removes export files older than ExportService::RETENTION_DAYS (EXP-D).
 */
class PruneExportsCommand extends Command
{
    protected $signature = 'reporting:prune-exports';

    protected $description = 'Hapus berkas ekspor yang lebih tua dari masa simpan';

    public function handle(ExportService $exports): int
    {
        $this->info($exports->prune().' berkas ekspor dihapus.');

        return self::SUCCESS;
    }
}
