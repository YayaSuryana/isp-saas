@php
    use App\Modules\Billing\Support\Rupiah;
@endphp
<x-layouts.portal title="Tagihan" heading="Tagihan & pembayaran" nav="billing">
    <div class="isp-tabs" role="tablist" aria-label="Bagian tagihan" data-isp-tabs hidden>
        <button class="isp-tab" type="button" role="tab" id="tab-tagihan" aria-controls="tagihan" aria-selected="true">Tagihan</button>
        <button class="isp-tab" type="button" role="tab" id="tab-riwayat" aria-controls="riwayat" aria-selected="false" tabindex="-1">Riwayat bayar</button>
    </div>

    <div role="tabpanel" id="tagihan" aria-labelledby="tab-tagihan" tabindex="0">
        <h2 class="isp-section-title">Belum dibayar</h2>
        @forelse ($unpaid as $invoice)
            <article class="isp-card isp-portal-invoice @if ($invoice->overdue) isp-portal-invoice--late @endif">
                <div class="isp-head-row">
                    <span class="isp-ticket__code">{{ $invoice->number }}</span>
                    <span @class(['isp-badge', 'isp-badge--'.$invoice->badge()['tone']])>{{ $invoice->badge()['label'] }}</span>
                </div>
                <h3 class="isp-card__title">{{ $packageNames[$invoice->serviceId] ?? 'Layanan internet' }}, {{ $invoice->periodStart->translatedFormat('F Y') }}</h3>
                <p class="isp-portal-amount isp-num">{{ Rupiah::format($invoice->outstanding) }}</p>
                <p class="isp-card__meta">Jatuh tempo {{ $invoice->dueDate->translatedFormat('j F Y') }}</p>
                <div class="isp-actions">
                    <form class="isp-btn--grow" method="POST" action="{{ route('portal.invoices.pay', $invoice->id) }}" data-isp-busy-form>
                        @csrf
                        <button class="isp-btn isp-btn--primary isp-btn--block" type="submit" data-busy-label="Membuka pembayaran…"><x-isp.icon name="payments" />Bayar</button>
                    </form>
                    <a class="isp-btn isp-btn--outline" href="{{ route('portal.invoices.show', $invoice->id) }}">Rincian</a>
                </div>
            </article>
        @empty
            <div class="isp-empty">
                <x-isp.icon name="check_circle" />
                <h2>Semua tagihan sudah dibayar</h2>
                <p>Tagihan baru akan muncul di sini saat terbit.</p>
            </div>
        @endforelse

        @if ($others->isNotEmpty())
            <h2 class="isp-section-title">Tagihan sebelumnya</h2>
            <ul class="isp-card isp-portal-rows">
                @foreach ($others as $invoice)
                    <li>
                        <a href="{{ route('portal.invoices.show', $invoice->id) }}">
                            <span>
                                <strong>{{ $invoice->periodStart->translatedFormat('F Y') }}</strong>
                                <small class="isp-num">{{ $invoice->number }}</small>
                            </span>
                            <span class="isp-portal-rows__end">
                                <span class="isp-num">{{ Rupiah::format($invoice->total) }}</span>
                                <span @class(['isp-badge', 'isp-badge--'.$invoice->badge()['tone']])>{{ $invoice->badge()['label'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div role="tabpanel" id="riwayat" aria-labelledby="tab-riwayat" tabindex="0">
        <h2 class="isp-section-title">Riwayat pembayaran</h2>
        @include('billing::portal._payments', ['payments' => $payments])
    </div>
</x-layouts.portal>
