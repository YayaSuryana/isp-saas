<x-layouts.admin title="Settings">
    <x-isp.page-header title="Settings" description="Data inti ISP: cabang, area, pengguna, dan parameter." />
    @include('core::settings._nav')

    <section class="isp-panel">
        <div class="isp-panel__head">
            <div>
                <h2 class="isp-panel__title">{{ $tenant->name }}</h2>
                <p class="isp-panel__description">Plan dan batas diatur oleh pengelola platform.</p>
            </div>
        </div>
        <dl class="isp-dl">
            <dt>Plan</dt>
            <dd>{{ $tenant->plan }}</dd>
            <dt>Maksimal pelanggan</dt>
            <dd class="isp-num">{{ number_format($tenant->max_customers, 0, ',', '.') }}</dd>
            <dt>Maksimal router</dt>
            <dd class="isp-num">{{ number_format($tenant->max_routers, 0, ',', '.') }}</dd>
            <dt>Berlaku sampai</dt>
            <dd>
                @if ($tenant->expired_at)
                    <span class="isp-num">{{ $tenant->expired_at->translatedFormat('j F Y') }}</span>
                    @if ($tenant->isExpired())
                        <x-isp.badge status="danger">Kedaluwarsa</x-isp.badge>
                    @endif
                @else
                    Tanpa batas waktu
                @endif
            </dd>
            <dt>Cabang</dt>
            <dd class="isp-num">{{ $branchCount }}</dd>
            <dt>Area</dt>
            <dd class="isp-num">{{ $areaCount }}</dd>
            <dt>Pengguna aktif</dt>
            <dd class="isp-num">{{ $activeUserCount }}</dd>
        </dl>
    </section>
</x-layouts.admin>
