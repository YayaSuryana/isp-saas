@php
    use App\Modules\Billing\Support\Rupiah;
@endphp
<x-layouts.portal title="Simulasi pembayaran" heading="Simulasi payment gateway" :subheading="$invoice->invoice_number" :back="route('portal.invoices.show', $invoice->id)" back-label="Kembali ke rincian tagihan" nav="billing">
    <div class="isp-alert isp-alert--warning" role="note">
        <x-isp.icon name="warning" />
        <span>Halaman ini hanya ada di lingkungan pengembangan dan demo (driver pembayaran Fake). Tidak ada uang yang berpindah. Di produksi, pelanggan membayar di halaman payment gateway.</span>
    </div>

    <section class="isp-card" aria-labelledby="ringkasan-bayar">
        <h2 class="isp-card__title" id="ringkasan-bayar">Total tagihan</h2>
        <p class="isp-portal-amount isp-num">{{ Rupiah::format((string) $charge->getRawOriginal('amount')) }}</p>
        <dl class="isp-facts">
            <div><dt>Invoice</dt><dd>{{ $invoice->invoice_number }}</dd></div>
            <div><dt>Referensi</dt><dd>{{ $charge->reference }}</dd></div>
        </dl>

        <form method="POST" action="{{ route('billing.fake-checkout.complete', $charge->reference) }}" data-isp-busy-form>
            @csrf
            <div class="isp-actions">
                <a class="isp-btn isp-btn--outline" href="{{ route('portal.invoices.show', $invoice->id) }}">Batalkan</a>
                <button class="isp-btn isp-btn--primary isp-btn--grow" type="submit" data-busy-label="Mengirim webhook…">Bayar (simulasi berhasil)</button>
            </div>
        </form>
    </section>
</x-layouts.portal>
