{{-- Table export for dompdf (A4, up to ExportService::PDF_MAX_ROWS rows). Inline CSS only. --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 22px 24px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 8px; color: #0b1c30; }
        h1 { font-size: 13px; margin: 0 0 2px; }
        .muted { color: #6a7686; }
        .head { border-bottom: 2px solid #c2410c; padding-bottom: 6px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-weight: bold; background: #eff2f7; padding: 4px 3px; }
        td { padding: 3px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $title }}</h1>
        <div class="muted">{{ $subtitle }} · {{ number_format(count($rows), 0, ',', '.') }} baris</div>
    </div>
    <table>
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th @class(['num' => $column['type'] === 'money'])>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach ($columns as $index => $column)
                        <td @class(['num' => $column['type'] === 'money'])>{{ $column['type'] === 'money' && $row[$index] !== null ? number_format((float) $row[$index], 0, ',', '.') : $row[$index] }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
