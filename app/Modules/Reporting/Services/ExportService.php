<?php

namespace App\Modules\Reporting\Services;

use App\Modules\Billing\Services\BillingExports;
use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Core\Services\UserDirectory;
use App\Modules\Reporting\Jobs\RunExport;
use App\Modules\Reporting\Models\Export;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Exports through the queue (KAK Modul 9, decisions EXP-A to EXP-E).
 *
 * The web request only stores an exports row and queues RunExport, so it
 * returns at once whatever the size. The worker runs in the tenant and the
 * branch of the user who asked, reads the rows in chunks, and writes the
 * file to the private disk. The file is downloaded through a signed link
 * valid for LINK_MINUTES, by that user only, and removed after
 * RETENTION_DAYS.
 */
class ExportService
{
    public const PDF_MAX_ROWS = 2000;

    public const LINK_MINUTES = 30;

    public const RETENTION_DAYS = 7;

    public const DISK = 'local';

    private const FILTER_KEYS = ['period', 'status', 'q', 'branch'];

    public function __construct(
        private TenantContext $tenantContext,
        private BranchContext $branchContext,
        private BillingExports $billing,
        private UserDirectory $users,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     *
     * @throws ExportRejectedException
     */
    public function request(Authenticatable $user, ExportType $type, ExportFormat $format, array $filters): Export
    {
        if (! $user->can('reporting.export') || ! $user->can($type->permission())) {
            throw new ExportRejectedException('Anda tidak punya izin untuk ekspor ini.');
        }

        if (! in_array($format, $type->formats(), true)) {
            throw new ExportRejectedException("{$type->label()} tidak tersedia dalam format {$format->label()}.");
        }

        $filters = array_filter(array_intersect_key($filters, array_flip(self::FILTER_KEYS)), fn ($value): bool => $value !== null && $value !== '');

        if ($format === ExportFormat::Pdf && $type !== ExportType::FinanceSummary) {
            $count = $this->count($type, $filters);

            if ($count > self::PDF_MAX_ROWS) {
                throw new ExportRejectedException(sprintf(
                    'PDF dibatasi %s baris, data ini %s baris. Pakai CSV atau Excel.',
                    number_format(self::PDF_MAX_ROWS, 0, ',', '.'), number_format($count, 0, ',', '.'),
                ));
            }
        }

        return DB::transaction(function () use ($user, $type, $format, $filters): Export {
            $export = Export::query()->create([
                'user_id' => $user->getAuthIdentifier(),
                'type' => $type->value,
                'format' => $format->value,
                'filters' => $filters,
                'status' => ExportStatus::Queued->value,
            ]);
            RunExport::dispatch($export->tenant_id, $export->id);

            return $export;
        });
    }

    /**
     * Runs one export in the worker. Called inside the export's tenant.
     */
    public function run(int $exportId): void
    {
        $export = Export::query()->find($exportId);

        if ($export === null || ! in_array($export->status, [ExportStatus::Queued->value, ExportStatus::Running->value], true)) {
            return;
        }

        $export->update(['status' => ExportStatus::Running->value, 'started_at' => now(), 'error' => null]);
        $previousBranch = $this->branchContext->id();
        $this->branchContext->set($this->users->branchOf((int) $export->user_id));
        $path = $this->pathFor($export);
        $disk = Storage::disk(self::DISK);
        $disk->makeDirectory(dirname($path));

        try {
            $rows = $this->write($export, $disk->path($path));
            $export->update([
                'status' => ExportStatus::Done->value, 'file_path' => $path, 'row_count' => $rows, 'finished_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $disk->delete($path);
            $export->update(['status' => ExportStatus::Queued->value, 'error' => mb_substr($exception->getMessage(), 0, 1000)]);

            throw $exception;
        } finally {
            $this->branchContext->set($previousBranch);
        }
    }

    /**
     * A run that failed and will not be retried any more (RunExport::failed);
     * until then a failed attempt leaves the export queued for the retry.
     */
    public function markFailed(int $exportId, string $error): void
    {
        Export::query()->whereKey($exportId)->whereIn('status', [ExportStatus::Queued->value, ExportStatus::Running->value])
            ->update(['status' => ExportStatus::Failed->value, 'error' => mb_substr($error, 0, 1000), 'finished_at' => now()]);
    }

    public function downloadUrl(Export $export): string
    {
        return URL::temporarySignedRoute('exports.download', now()->addMinutes(self::LINK_MINUTES), ['export' => $export->id]);
    }

    public function fileName(Export $export): string
    {
        $type = ExportType::from($export->type);
        $period = $export->filters['period'] ?? $export->created_at->format('Y-m');

        return sprintf('%s-%s-%d.%s', str_replace('_', '-', $type->value), $period, $export->id, $export->format);
    }

    /**
     * Removes files older than RETENTION_DAYS (all tenants); returns how
     * many.
     */
    public function prune(): int
    {
        $old = DB::table('exports')
            ->where('status', ExportStatus::Done->value)
            ->where('finished_at', '<', now()->subDays(self::RETENTION_DAYS))
            ->get(['id', 'file_path']);

        foreach ($old as $row) {
            if ($row->file_path !== null) {
                Storage::disk(self::DISK)->delete($row->file_path);
            }

            DB::table('exports')->where('id', $row->id)->update(['status' => ExportStatus::Expired->value, 'file_path' => null, 'updated_at' => now()]);
        }

        return $old->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function count(ExportType $type, array $filters): int
    {
        return match ($type) {
            ExportType::Invoices => $this->billing->invoiceCount($filters),
            ExportType::Payments => $this->billing->paymentCount($filters),
            ExportType::FinanceSummary => 1,
        };
    }

    private function write(Export $export, string $file): int
    {
        $type = ExportType::from($export->type);
        $format = ExportFormat::from($export->format);
        $filters = $export->filters ?? [];
        $timezone = BillingSettings::forTenant($export->tenant_id)->timezone;
        $subtitle = $this->subtitle($filters, $timezone);

        if ($type === ExportType::FinanceSummary) {
            $dashboard = app(FinanceDashboard::class);
            $period = $dashboard->period($filters['period'] ?? null);
            (new ExportWriter($format, $file, [], $type->label(), $subtitle))->writePdf(view('reporting::exports.summary-pdf', [
                'summary' => $dashboard->summary($period), 'period' => $period, 'subtitle' => $subtitle,
            ])->render());

            return 1;
        }

        [$columns, $rows] = match ($type) {
            ExportType::Invoices => [$this->billing->invoiceColumns(), $this->billing->invoiceRows($filters)],
            ExportType::Payments => [$this->billing->paymentColumns(), $this->billing->paymentRows($filters)],
        };

        $writer = new ExportWriter($format, $file, $columns, $type->label(), $subtitle);

        foreach ($rows as $values) {
            $writer->add($values);
        }

        return $writer->close();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function subtitle(array $filters, \DateTimeZone $timezone): string
    {
        $parts = [];

        if (isset($filters['period']) && preg_match('/^(\d{4})-(\d{2})$/', (string) $filters['period'], $match) === 1) {
            $parts[] = 'Periode '.CarbonImmutable::create((int) $match[1], (int) $match[2], 1)->locale('id')->translatedFormat('F Y');
        }

        $parts[] = 'Dibuat '.CarbonImmutable::now($timezone)->locale('id')->translatedFormat('j M Y H:i T');

        return implode(' · ', $parts);
    }

    private function pathFor(Export $export): string
    {
        return "exports/{$export->tenant_id}/{$export->id}.{$export->format}";
    }
}
