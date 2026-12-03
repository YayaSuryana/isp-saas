<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Reporting\Http\Requests\ExportRequest;
use App\Modules\Reporting\Models\Export;
use App\Modules\Reporting\Services\ExportFormat;
use App\Modules\Reporting\Services\ExportRejectedException;
use App\Modules\Reporting\Services\ExportService;
use App\Modules\Reporting\Services\ExportStatus;
use App\Modules\Reporting\Services\ExportType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Ekspor saya" (decisions EXP-A to EXP-E): a user sees and downloads only
 * the exports they asked for.
 */
class ExportController
{
    public function __construct(private ExportService $exports) {}

    public function index(Request $request): View
    {
        $exports = Export::query()->where('user_id', $request->user()->id)->latest('id')->limit(20)->get();

        return view('reporting::exports.index', [
            'exports' => $exports,
            'links' => $exports->where('status', ExportStatus::Done->value)->mapWithKeys(fn (Export $export) => [$export->id => $this->exports->downloadUrl($export)]),
            'pending' => $exports->contains(fn (Export $export) => ExportStatus::from($export->status)->isPending()),
            'timezone' => BillingSettings::forTenant($request->user()->tenant_id)->timezone,
        ]);
    }

    public function store(ExportRequest $request): RedirectResponse
    {
        try {
            $export = $this->exports->request(
                $request->user(),
                ExportType::from($request->validated('type')),
                ExportFormat::from($request->validated('format')),
                $request->safe()->only(['period', 'status', 'q', 'branch']),
            );
        } catch (ExportRejectedException $exception) {
            return back()->withErrors(['export' => $exception->getMessage()]);
        }

        return redirect()->route('exports.index')->with('status', sprintf(
            '%s (%s) masuk antrean dan diproses di latar belakang. Tautan unduh muncul di sini setelah selesai.',
            ExportType::from($export->type)->label(), ExportFormat::from($export->format)->label(),
        ));
    }

    public function status(Request $request): JsonResponse
    {
        return response()->json(Export::query()->where('user_id', $request->user()->id)->latest('id')->limit(20)
            ->get(['id', 'status', 'row_count'])->map(fn (Export $export): array => ['id' => $export->id, 'status' => $export->status, 'rows' => $export->row_count]));
    }

    public function download(Request $request, Export $export): StreamedResponse
    {
        abort_unless($export->user_id === $request->user()->id, 403);
        abort_unless($export->status === ExportStatus::Done->value && $export->file_path !== null && Storage::disk(ExportService::DISK)->exists($export->file_path), 410, 'Berkas ekspor sudah tidak tersedia.');

        return Storage::disk(ExportService::DISK)->download($export->file_path, $this->exports->fileName($export), [
            'Content-Type' => ExportFormat::from($export->format)->mimeType(),
        ]);
    }
}
