<x-layouts.admin title="Settings">
    <x-isp.page-header title="Settings" description="Langganan platform dan data inti {{ $tenant->name }}." />
    @include('core::settings._nav')

    <section class="mb-4" aria-labelledby="settings-plan-heading">
        <div class="isp-section-head">
            <h2 class="isp-section-title" id="settings-plan-heading">Langganan</h2>
            <p class="isp-section-head__note">Plan dan batas diatur oleh pengelola platform.</p>
        </div>
        <div class="row">
            <div class="col-sm-6 col-xl-3 mb-4">
                <x-isp.stat-card label="Plan" icon="workspace_premium" :value="$tenant->plan" />
            </div>
            <div class="col-sm-6 col-xl-3 mb-4">
                <x-isp.stat-card label="Maksimal pelanggan" icon="group" tone="info"
                    :value="number_format($tenant->max_customers, 0, ',', '.')" hint="Pelanggan baru ditolak setelah batas tercapai." />
            </div>
            <div class="col-sm-6 col-xl-3 mb-4">
                <x-isp.stat-card label="Maksimal router" icon="router" tone="warning"
                    :value="number_format($tenant->max_routers, 0, ',', '.')" hint="Router baru ditolak setelah batas tercapai." />
            </div>
            <div class="col-sm-6 col-xl-3 mb-4">
                @if ($tenant->expired_at === null)
                    <x-isp.stat-card label="Berlaku sampai" icon="calendar_month" tone="success" value="Tanpa batas" hint="Langganan tidak punya tanggal akhir." />
                @elseif ($tenant->isExpired())
                    <x-isp.stat-card label="Berlaku sampai" icon="calendar_month" :alert="true" badge="Kedaluwarsa"
                        :value="$tenant->expired_at->translatedFormat('j M Y')" hint="Hubungi pengelola platform untuk memperpanjang." />
                @else
                    <x-isp.stat-card label="Berlaku sampai" icon="calendar_month" tone="success"
                        :value="$tenant->expired_at->translatedFormat('j M Y')" :hint="'Sisa '.(int) now()->diffInDays($tenant->expired_at).' hari.'" />
                @endif
            </div>
        </div>
    </section>

    <section aria-labelledby="settings-data-heading">
        <div class="isp-section-head">
            <h2 class="isp-section-title" id="settings-data-heading">Data inti</h2>
        </div>
        <div class="row">
            <div class="col-sm-6 col-xl-3 mb-3">
                <x-isp.shortcut :href="route('settings.branches.index')" label="Cabang" :value="number_format($branchCount, 0, ',', '.')" icon="store" tone="info" />
            </div>
            <div class="col-sm-6 col-xl-3 mb-3">
                <x-isp.shortcut :href="route('settings.areas.index')" label="Area layanan" :value="number_format($areaCount, 0, ',', '.')" icon="location_on" tone="warning" />
            </div>
            <div class="col-sm-6 col-xl-3 mb-3">
                <x-isp.shortcut :href="route('settings.users.index')" label="Pengguna aktif" :value="number_format($activeUserCount, 0, ',', '.')" icon="group" tone="success" />
            </div>
            <div class="col-sm-6 col-xl-3 mb-3">
                <x-isp.shortcut :href="route('settings.values.index')" label="Parameter" :value="number_format($settingCount, 0, ',', '.')" icon="tune" />
            </div>
        </div>
    </section>
</x-layouts.admin>
