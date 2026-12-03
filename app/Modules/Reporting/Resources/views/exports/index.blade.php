@use('App\Modules\Reporting\Services\ExportFormat')
@use('App\Modules\Reporting\Services\ExportService')
@use('App\Modules\Reporting\Services\ExportStatus')
@use('App\Modules\Reporting\Services\ExportType')
@php
    $filterText = function (array $filters): string {
        $parts = [];
        if (isset($filters['period'])) { $parts[] = \Carbon\CarbonImmutable::createFromFormat('!Y-m', $filters['period'])->locale('id')->translatedFormat('F Y'); }
        if (isset($filters['status'])) { $parts[] = ['unpaid' => 'Belum bayar', 'overdue' => 'Terlambat', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'][$filters['status']] ?? $filters['status']; }
        if (isset($filters['q'])) { $parts[] = '"'.$filters['q'].'"'; }
        return $parts === [] ? 'Semua' : implode(' · ', $parts);
    };
@endphp
<x-layouts.admin title="Ekspor saya">
    <x-isp.page-header title="Ekspor saya" :description="'Berkas dibuat di latar belakang. Tautan unduh berlaku '.ExportService::LINK_MINUTES.' menit sejak halaman dibuka; berkas disimpan '.ExportService::RETENTION_DAYS.' hari.'" />
    <x-isp.flash />
    @error('export')
        <div class="alert alert-danger isp-flash" role="alert">{{ $message }}</div>
    @enderror

    <x-isp.table class="isp-table-stack" title="Daftar ekspor" :description="$exports->count().' ekspor terakhir'" :empty="$exports->isEmpty()"
        empty-title="Belum ada ekspor" empty-text="Mulai ekspor dari halaman Dashboard atau Tagihan & Kasir.">
        <x-slot:head>
            <th scope="col">Data</th>
            <th scope="col">Filter</th>
            <th scope="col">Diminta</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-right">Baris</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>
        @foreach ($exports as $export)
            @php($state = ExportStatus::from($export->status))
            <tr data-export-id="{{ $export->id }}" data-export-status="{{ $export->status }}">
                <td>
                    <span class="isp-table__name">{{ ExportType::from($export->type)->label() }}</span>
                    <span class="isp-table__sub">{{ ExportFormat::from($export->format)->label() }}</span>
                </td>
                <td data-label="Filter">{{ $filterText($export->filters ?? []) }}</td>
                <td class="isp-num text-nowrap" data-label="Diminta">{{ $export->created_at->setTimezone($timezone)->locale('id')->translatedFormat('j M H:i') }}</td>
                <td data-label="Status">
                    <x-isp.badge :status="$state->tone()" :dot="true">{{ $state->label() }}</x-isp.badge>
                    @if ($state === ExportStatus::Failed && $export->error)
                        <span class="isp-table__sub">{{ \Illuminate\Support\Str::limit($export->error, 140) }}</span>
                    @endif
                </td>
                <td class="text-right isp-num" data-label="Baris">{{ $export->row_count === null || $export->type === ExportType::FinanceSummary->value ? '–' : number_format($export->row_count, 0, ',', '.') }}</td>
                <td class="text-right">
                    @if (isset($links[$export->id]))
                        <a href="{{ $links[$export->id] }}" class="btn btn-sm btn-primary text-nowrap"><x-isp.icon name="download" />Unduh</a>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-isp.table>

    @if ($pending)
        <div data-isp-export-poll="{{ route('exports.status') }}" hidden></div>
    @endif
</x-layouts.admin>
