{{-- Finance summary of one month for dompdf (A4 portrait): the dashboard figures as tables. --}}
@php
    $rp = fn (string $amount): string => 'Rp'.number_format((float) $amount, 0, ',', '.');
    $labels = collect($summary['series'])->pluck('label', 'key');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan ringkas keuangan</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #0b1c30; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 16px 0 6px; }
        .muted { color: #6a7686; }
        .head { border-bottom: 2px solid #c2410c; padding-bottom: 8px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #eff2f7; padding: 5px; }
        td { padding: 5px; border-bottom: 1px solid #e5e7eb; }
        .num { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    <div class="head">
        <h1>Laporan ringkas keuangan · {{ $period->locale('id')->translatedFormat('F Y') }}</h1>
        <div class="muted">{{ $subtitle }}</div>
    </div>

    <table>
        <tr><td>Total pendapatan bulan ini</td><td class="num">{{ $rp($summary['revenue']) }}</td></tr>
        <tr><td>Tagihan belum lunas (per hari ini)</td><td class="num">{{ $rp($summary['unpaid']['amount']) }} · {{ $summary['unpaid']['count'] }} invoice</td></tr>
        <tr><td>Saldo mengendap reseller</td><td class="num">{{ $rp($summary['heldBalance']) }}</td></tr>
        <tr><td>Kolektibilitas tagihan periode ini</td><td class="num">{{ $summary['collectibility']['percent'] === null ? '–' : number_format($summary['collectibility']['percent'], 1, ',', '.').'%' }} ({{ $rp($summary['collectibility']['paid']) }} dari {{ $rp($summary['collectibility']['billed']) }})</td></tr>
    </table>

    <h2>Pendapatan per layanan</h2>
    <table>
        <tr><th>Layanan</th><th class="num">Nominal</th></tr>
        @foreach ($summary['revenueByService'] as $key => $amount)
            <tr><td>{{ $labels[$key] ?? $key }}</td><td class="num">{{ $rp($amount) }}</td></tr>
        @endforeach
    </table>

    <h2>Tren pendapatan bulanan</h2>
    <table>
        <tr><th>Bulan</th>@foreach ($summary['series'] as $item)<th class="num">{{ $item['label'] }}</th>@endforeach<th class="num">Total</th></tr>
        @foreach ($summary['months'] as $month)
            <tr><td>{{ $month['fullLabel'] }}</td>@foreach ($summary['series'] as $item)<td class="num">{{ $rp($month['values'][$item['key']]) }}</td>@endforeach<td class="num">{{ $rp($month['total']) }}</td></tr>
        @endforeach
    </table>

    <h2>Aging piutang (per hari ini)</h2>
    <table>
        <tr><th>Kelompok</th><th class="num">Nominal</th><th class="num">Pelanggan</th></tr>
        <tr><td>Lancar (belum jatuh tempo)</td><td class="num">{{ $rp($summary['aging']['current']['amount']) }}</td><td class="num">{{ $summary['aging']['current']['customers'] }}</td></tr>
        <tr><td>Masa tenggang (1–{{ $summary['aging']['graceDays'] }} hari)</td><td class="num">{{ $rp($summary['aging']['grace']['amount']) }}</td><td class="num">{{ $summary['aging']['grace']['customers'] }}</td></tr>
        <tr><td>Overdue (lebih dari {{ $summary['aging']['graceDays'] }} hari)</td><td class="num">{{ $rp($summary['aging']['overdue']['amount']) }}</td><td class="num">{{ $summary['aging']['overdue']['customers'] }}</td></tr>
    </table>
</body>
</html>
