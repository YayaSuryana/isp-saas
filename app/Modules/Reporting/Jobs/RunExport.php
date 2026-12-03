<?php

namespace App\Modules\Reporting\Jobs;

use App\Modules\Reporting\Services\ExportService;
use App\Shared\Queue\AlertsOnFailure;
use App\Shared\Queue\FailureAlert;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * One export (ExportService::run) in the tenant that asked for it. Queued
 * after commit, so it sees its exports row. A job that keeps failing marks
 * the export failed and raises a NOC alert (ISO-F).
 */
class RunExport implements AlertsOnFailure, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 30;

    public int $timeout = 900;

    public function __construct(public int $tenantId, public int $exportId)
    {
        $this->afterCommit();
    }

    public function handle(TenantContext $tenantContext, ExportService $exports): void
    {
        $tenantContext->run($this->tenantId, fn () => $exports->run($this->exportId));
    }

    public function failed(Throwable $exception): void
    {
        app(TenantContext::class)->run($this->tenantId, fn () => app(ExportService::class)->markFailed($this->exportId, $exception->getMessage()));
    }

    public function failureAlert(Throwable $exception): FailureAlert
    {
        return new FailureAlert($this->tenantId, 'export', "Ekspor #{$this->exportId} gagal", "export:{$this->exportId}", ['export_id' => $this->exportId]);
    }
}
