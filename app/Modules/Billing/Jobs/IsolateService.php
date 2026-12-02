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
 * Auto-isolation of one service. Idempotent: it checks again when it runs,
 * so a duplicate or a retry does nothing once the service is isolated or
 * the invoice is paid.
 */
class IsolateService implements AlertsOnFailure, ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = Retry::TRIES;

    /** @var list<int> */
    public array $backoff = Retry::BACKOFF;

    public int $timeout = 60;

    public int $uniqueFor = 3600;

    public function __construct(public int $tenantId, public int $serviceId) {}

    public function uniqueId(): string
    {
        return (string) $this->serviceId;
    }

    public function handle(IsolirService $isolir): void
    {
        $isolir->isolate($this->tenantId, $this->serviceId, now());
    }

    public function failureAlert(Throwable $exception): FailureAlert
    {
        return new FailureAlert(
            $this->tenantId, 'isolation', "Isolir otomatis layanan #{$this->serviceId} gagal",
            "isolation:{$this->serviceId}", ['internet_service_id' => $this->serviceId],
        );
    }
}
