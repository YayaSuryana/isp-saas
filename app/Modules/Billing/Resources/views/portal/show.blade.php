@php
    use App\Modules\Billing\Support\Rupiah;
    $badge = $invoice->badge();
@endphp
<x-layouts.portal title="Tagihan {{ $invoice->number }}" heading="Rincian tagihan" :subheading="$invoice->number" :back="route('portal.invoices.index')" back-label="Kembali ke daftar tagihan" nav="billing">
    <section class="isp-card" aria-labelledby="rincian">
        <div class="isp-head-row">
            <h2 class="isp-card__title" id="rincian">{{ $packageName ?? 'Layanan internet' }}</h2>
            <span @class(['isp-badge', 'isp-badge--'.$badge['tone']])>{{ $badge['label'] }}</span>
        </div>
        <p class="isp-card__meta">Periode {{ $invoice->periodStart->translatedFormat('j M Y') }} sampai {{ $invoice->periodEnd->translatedFormat('j M Y') }}</p>

        <dl class="isp-portal-money">
            <div><dt>Biaya layanan</dt><dd class="isp-num">{{ Rupiah::format($invoice->subtotal) }}</dd></div>
            @if ($invoice->hasTax())
                <div><dt>Pajak</dt><dd class="isp-num">{{ Rupiah::format($invoice->tax) }}</dd></div>
            @endif
            @if (Rupiah::isPositive($invoice->penalty))
                <div><dt>Denda keterlambatan</dt><dd class="isp-num">{{ Rupiah::format($invoice->penalty) }}</dd></div>
            @endif
            @if (Rupiah::isPositive($invoice->discount))
                <div><dt>Diskon</dt><dd class="isp-num">−{{ Rupiah::format($invoice->discount) }}</dd></div>
            @endif
            <div class="isp-portal-money__total"><dt>Total</dt><dd class="isp-num">{{ Rupiah::format($invoice->total) }}</dd></div>
            @if ($invoice->isPayable() && $invoice->outstanding !== $invoice->total)
                <div class="isp-portal-money__total"><dt>Sisa yang harus dibayar</dt><dd class="isp-num">{{ Rupiah::format($invoice->outstanding) }}</dd></div>
            @endif
        </dl>

        <dl class="isp-facts">
            <div><dt>Jatuh tempo</dt><dd>{{ $invoice->dueDate->translatedFormat('j F Y') }}</dd></div>
            <div><dt>{{ $invoice->paidAt ? 'Lunas pada' : 'Status' }}</dt><dd>{{ $invoice->paidAt?->translatedFormat('j F Y, H:i') ?? $badge['label'] }}</dd></div>
        </dl>

        @if ($invoice->isPayable())
            <form method="POST" action="{{ route('portal.invoices.pay', $invoice->id) }}" data-isp-busy-form>
                @csrf
                <button class="isp-btn isp-btn--primary isp-btn--block isp-portal-pay" type="submit" data-busy-label="Membuka pembayaran…"><x-isp.icon name="payments" />Bayar {{ Rupiah::format($invoice->outstanding) }}</button>
            </form>
            <p class="isp-note">Anda diarahkan ke halaman payment gateway untuk memilih QRIS, virtual account, atau metode lain. Status tagihan berubah menjadi lunas setelah pembayaran diterima. Muat ulang halaman ini untuk melihatnya.</p>
        @endif
    </section>

    <h2 class="isp-section-title">Pembayaran untuk tagihan ini</h2>
    @include('billing::portal._payments', ['payments' => $payments])
</x-layouts.portal>
