<?php

namespace App\Modules\Billing\Jobs;

use App\Modules\Billing\Services\IsolirService;
use App\Shared\Queue\AlertsOnFailure;
use App\Shared\Queue\FailureAlert;
use App\Shared\Queue\Retry;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Restores one service isolated by the system, after a payment or in the
 * daily run. Idempotent like IsolateService.
 */
class RestoreService implements AlertsOnFailure, ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = Retry::TRIES;

    /** @var list<int> */
    public array $backoff = Retry::BACKOFF;

    public int $timeout = 60;

    public int $uniqueFor = 3600;

    public function __construct(public int $tenantId, public int $serviceId, public string $reason) {}

    public function uniqueId(): string
    {
        return (string) $this->serviceId;
    }

    public function handle(IsolirService $isolir): void
    {
        $isolir->restore($this->tenantId, $this->serviceId, $this->reason, now());
    }

    public function failureAlert(Throwable $exception): FailureAlert
    {
        return new FailureAlert(
            $this->tenantId, 'restoration', "Buka isolir otomatis layanan #{$this->serviceId} gagal",
            "restoration:{$this->serviceId}", ['internet_service_id' => $this->serviceId],
        );
    }
}
