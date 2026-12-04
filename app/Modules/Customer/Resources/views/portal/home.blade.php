@php
    use App\Modules\Billing\Services\PortalInvoice;
    use App\Modules\Customer\Services\CustomerStatus;

    $isolated = collect($services)->contains(fn ($service) => $service->status === CustomerStatus::Isolated);
@endphp
<x-layouts.portal title="Beranda" :heading="'Halo, '.$firstName" nav="home">
    @if ($isolated)
        <div class="isp-alert isp-alert--danger" role="status">
            <x-isp.icon name="block" />
            <span>
                Layanan Anda sedang diisolir.
                @if ($invoice?->isPayable())
                    Setelah tagihan di bawah dibayar, layanan aktif kembali otomatis dalam beberapa menit.
                @else
                    Hubungi ISP Anda untuk informasi lebih lanjut.
                @endif
            </span>
        </div>
    @endif

    @forelse ($services as $service)
        <section class="isp-portal-service" aria-labelledby="layanan-{{ $service->id }}">
            <div class="isp-portal-service__top">
                <span @class(['isp-badge', 'isp-badge--'.($service->status->tone() ?? 'neutral')])><span class="isp-badge__dot"></span>{{ $service->status === CustomerStatus::Active ? 'Layanan aktif' : 'Layanan '.mb_strtolower($service->status->label()) }}</span>
                <span class="isp-portal-service__code isp-num">{{ $service->code }}</span>
            </div>
            <h2 class="isp-portal-service__package" id="layanan-{{ $service->id }}">{{ $service->packageName ?? 'Paket belum diatur' }}</h2>
            <p class="isp-portal-service__meta">{{ strtoupper($service->serviceType) }} @if ($service->staticIp) · IP {{ $service->staticIp }} @endif</p>
        </section>
    @empty
        <div class="isp-empty">
            <x-isp.icon name="router" />
            <h2>Belum ada layanan</h2>
            <p>Layanan internet Anda belum terdaftar. Hubungi ISP Anda.</p>
        </div>
    @endforelse

    <section class="isp-card isp-portal-bill" aria-labelledby="tagihan-terdekat">
        <div class="isp-head-row">
            <h2 class="isp-card__title" id="tagihan-terdekat">Tagihan terdekat</h2>
            @if ($invoice)
                <span @class(['isp-badge', 'isp-badge--'.$invoice->badge()['tone']])>{{ $invoice->overdue ? 'Terlambat' : 'Jatuh tempo '.$invoice->dueDate->translatedFormat('j M Y') }}</span>
            @endif
        </div>

        @if ($invoice)
            <p class="isp-portal-amount isp-num">{{ PortalInvoice::money($invoice->outstanding) }}</p>
            <p class="isp-card__meta">
                {{ $packageNames[$invoice->serviceId] ?? 'Layanan internet' }}, periode {{ $invoice->periodStart->translatedFormat('F Y') }}
                @if ($invoice->hasTax()) · termasuk pajak {{ PortalInvoice::money($invoice->tax) }} @endif
            </p>
            <p class="isp-card__meta isp-num">{{ $invoice->number }}@if ($invoice->overdue) · jatuh tempo {{ $invoice->dueDate->translatedFormat('j M Y') }}@endif</p>
            <div class="isp-actions">
                <form class="isp-btn--grow" method="POST" action="{{ route('portal.invoices.pay', $invoice->id) }}" data-isp-busy-form>
                    @csrf
                    <button class="isp-btn isp-btn--primary isp-btn--block" type="submit" data-busy-label="Membuka pembayaran…"><x-isp.icon name="payments" />Bayar sekarang</button>
                </form>
                <a class="isp-btn isp-btn--outline" href="{{ route('portal.invoices.show', $invoice->id) }}">Rincian</a>
            </div>
        @else
            <p class="isp-portal-clear"><x-isp.icon name="check_circle" />Tidak ada tagihan yang belum dibayar.</p>
        @endif
    </section>

    <h2 class="isp-section-title">Akses cepat</h2>
    <nav class="isp-portal-shortcuts" aria-label="Akses cepat">
        <a href="{{ route('portal.invoices.index') }}"><x-isp.icon name="receipt_long" />Tagihan saya</a>
        <a href="{{ route('portal.invoices.index') }}#riwayat"><x-isp.icon name="history" />Riwayat bayar</a>
        <a href="{{ route('portal.tickets.create') }}"><x-isp.icon name="support" />Lapor gangguan</a>
        <a href="{{ route('portal.devices.index') }}"><x-isp.icon name="restart_alt" />Restart router</a>
    </nav>
</x-layouts.portal>
