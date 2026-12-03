{{-- Dashboard header actions: period filter and the export menu (reporting.export). --}}
<form method="GET" action="{{ route('dashboard') }}" class="isp-period-filter">
    <label for="dashboard-period" class="sr-only">Periode</label>
    <x-isp.icon name="calendar_month" />
    <select id="dashboard-period" name="period" class="custom-select" data-isp-autosubmit>
        @foreach ($finance['periods'] as $option)
            <option value="{{ $option->format('Y-m') }}" @selected($option->format('Y-m') === $finance['period']->format('Y-m'))>
                {{ $option->copy()->startOfMonth()->locale('id')->translatedFormat('j M Y') }} – {{ $option->copy()->endOfMonth()->locale('id')->translatedFormat('j M Y') }}
            </option>
        @endforeach
    </select>
    <noscript><button type="submit" class="btn btn-outline-secondary">Tampilkan</button></noscript>
</form>
@can('reporting.export')
    <div class="dropdown">
        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <x-isp.icon name="download" />Export Laporan (Excel/PDF)
        </button>
        <div class="dropdown-menu dropdown-menu-right">
            @foreach ([['finance_summary', 'pdf', 'Laporan ringkas (PDF)'], ['payments', 'xlsx', 'Transaksi masuk (Excel)'], ['payments', 'csv', 'Transaksi masuk (CSV)']] as [$type, $format, $label])
                <form method="POST" action="{{ route('exports.store') }}">
                    @csrf
                    <input type="hidden" name="type" value="{{ $type }}">
                    <input type="hidden" name="format" value="{{ $format }}">
                    <input type="hidden" name="period" value="{{ $finance['period']->format('Y-m') }}">
                    <button type="submit" class="dropdown-item">{{ $label }}</button>
                </form>
            @endforeach
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="{{ route('exports.index') }}">Ekspor saya</a>
        </div>
    </div>
@endcan
