{{-- Payment receipt for dompdf (A5). Inline CSS only; DejaVu Sans covers the characters used. --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $payment->reference_number }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #0b1c30; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .muted { color: #6a7686; }
        .brand { border-bottom: 2px solid #c2410c; padding-bottom: 8px; margin-bottom: 12px; }
        .status { display: inline-block; padding: 3px 10px; border-radius: 10px; font-weight: bold; font-size: 10px; }
        .paid { background: #dcfce7; color: #166534; }
        .partial { background: #fef3c7; color: #b45309; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        td { padding: 5px 0; vertical-align: top; }
        td.value { text-align: right; font-weight: bold; }
        tr.total td { border-top: 1px solid #d5dbe3; padding-top: 8px; font-size: 13px; }
        .footer { margin-top: 18px; font-size: 9px; color: #6a7686; }
    </style>
</head>
<body>
    <div class="brand">
        <h1>{{ $tenantName }}</h1>
        <div class="muted">Struk pembayaran tagihan internet</div>
    </div>

    <table>
        <tr><td>No. struk</td><td class="value">{{ $payment->reference_number }}</td></tr>
        <tr><td>Tanggal bayar</td><td class="value">{{ $paidAt }}</td></tr>
        <tr><td>Invoice</td><td class="value">{{ $invoice->invoice_number }}</td></tr>
        <tr><td>Pelanggan</td><td class="value">{{ $customer['name'] }} ({{ $customer['code'] }})</td></tr>
        @if ($packageName)
            <tr><td>Paket</td><td class="value">{{ $packageName }}</td></tr>
        @endif
        <tr><td>Periode</td><td class="value">{{ $invoice->period_start->format('d/m/Y') }} – {{ $invoice->period_end->format('d/m/Y') }}</td></tr>
        <tr><td>Cara bayar</td><td class="value">{{ $payment->gateway === 'manual' ? 'Kasir · '.$payment->payment_method : 'Online · '.$payment->gateway }}</td></tr>
    </table>

    <table>
        <tr><td>Total tagihan</td><td class="value">{{ $invoiceTotal }}</td></tr>
        @if ($tendered)
            <tr><td>Uang diterima</td><td class="value">{{ $tendered }}</td></tr>
        @endif
        @if ($change)
            <tr><td>Kembalian</td><td class="value">{{ $change }}</td></tr>
        @endif
        <tr class="total"><td>Dibayar</td><td class="value">{{ $amount }}</td></tr>
        <tr><td>Sisa tagihan</td><td class="value">{{ $outstanding }}</td></tr>
    </table>

    <p style="margin-top: 12px;">
        <span class="status {{ $paid ? 'paid' : 'partial' }}">{{ $paid ? 'LUNAS' : 'BELUM LUNAS' }}</span>
    </p>

    <div class="footer">
        @if ($operator)
            Diterima oleh {{ $operator }}.
        @endif
        @if ($payment->notes)
            Catatan: {{ $payment->notes }}
        @endif
        <br>Dokumen ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan.
    </div>
</body>
</html>
