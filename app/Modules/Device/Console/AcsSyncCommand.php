<?php

namespace App\Modules\Device\Console;

use App\Modules\Device\Jobs\SyncAcsDevices;
use App\Shared\Integrations\IntegrationException;
use Illuminate\Console\Command;

/**
 * Runs the GenieACS device sync now, in this process, and prints the counts.
 * The scheduler queues the same job every 10 minutes.
 */
class AcsSyncCommand extends Command
{
    protected $signature = 'acs:sync';

    protected $description = 'Salin perangkat GenieACS ke acs_devices, ditautkan lewat username PPPoE';

    public function handle(): int
    {
        try {
            $result = $this->laravel->call([new SyncAcsDevices, 'handle']);
        } catch (IntegrationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%d perangkat di GenieACS: %d disimpan, %d username PPPoE tidak cocok dengan layanan, %d tanpa username PPPoE.',
            $result['devices'], $result['stored'], $result['unmatched'], $result['withoutUsername'],
        ));

        return self::SUCCESS;
    }
}
