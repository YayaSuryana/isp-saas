<?php

namespace App\Modules\Gis\Http\Controllers;

use App\Modules\Gis\Http\Requests\AssetImportRequest;
use App\Modules\Gis\Services\AssetImport;
use App\Modules\Gis\Services\AssetImportException;
use App\Modules\Gis\Services\AssetKind;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bulk import of ODC and ODP coordinates from CSV (decision GIS-F).
 */
class AssetImportController
{
    public function create(): View
    {
        return view('gis::import.create', ['kinds' => AssetKind::cases()]);
    }

    public function store(AssetImportRequest $request, AssetImport $import): RedirectResponse
    {
        $kind = AssetKind::from($request->validated('kind'));

        try {
            $result = $import->import($kind, $request->file('file')->getRealPath());
        } catch (AssetImportException $exception) {
            return back()->withInput()->with('importErrors', $exception->errors)
                ->withErrors(['file' => 'Berkas ditolak, tidak ada data yang disimpan. Perbaiki baris di bawah lalu unggah lagi.']);
        }

        return redirect()->route('network-gis.import.create')->with('status', sprintf(
            'Impor %s selesai: %d dibuat, %d diperbarui, %d tidak berubah.',
            $kind->label(), $result->created, $result->updated, $result->unchanged,
        ));
    }

    public function template(string $kind): StreamedResponse
    {
        $kind = AssetKind::from($kind);

        return response()->streamDownload(function () use ($kind): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, $kind->columns(), ',', '"', '');

            foreach ($kind->sample() as $row) {
                fputcsv($out, $row, ',', '"', '');
            }

            fclose($out);
        }, "contoh-{$kind->value}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
