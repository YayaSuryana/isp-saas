{{--
    Dashboard. Finance (admin-dashboard.png, FIN-A to FIN-E) for users with
    billing.view; customer counts (S2.7) for users with customer.view; Core
    shortcuts for users who may open Settings.
--}}
@php
    $statusTones = ['pending' => 'info', 'active' => 'success', 'isolated' => 'warning', 'terminated' => 'danger'];
    $statusIcons = ['pending' => 'construction', 'active' => 'how_to_reg', 'isolated' => 'warning', 'terminated' => 'person_off'];
    $number = fn (int $value): string => number_format($value, 0, ',', '.');
@endphp
<x-layouts.admin title="Dashboard">
    <x-isp.page-header
        title="Dashboard"
        description="Ringkasan penerimaan billing langganan, pelanggan korporat, dan mutasi deposit agen reseller.">
        @if ($finance !== null)
            <x-slot:actions>
                @include('reporting::partials.finance-actions', ['finance' => $finance])
            </x-slot:actions>
        @endif
    </x-isp.page-header>
    @error('export')
        <div class="alert alert-danger isp-flash" role="alert">{{ $message }}</div>
    @enderror

    @if ($openAlerts > 0)
        <div class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between" role="status">
            <span><x-isp.icon name="notification_important" /> {{ $openAlerts }} peringatan sistem belum ditindaklanjuti.</span>
            <a href="{{ route('system-status.index') }}" class="btn btn-sm btn-danger">Buka System Status</a>
        </div>
    @endif

    @if ($finance !== null)
        @include('reporting::partials.finance', ['finance' => $finance])
    @endif

    @if ($customers !== null)
        <section class="mb-4" aria-labelledby="dashboard-customer-heading">
            <div class="isp-section-head">
                <h2 class="isp-section-title" id="dashboard-customer-heading">Pelanggan</h2>
                <p class="isp-section-head__note isp-num">{{ $number($customers['total']) }} pelanggan terdaftar</p>
            </div>
            <div class="row">
                @foreach ($customers['byStatus'] as ['status' => $status, 'count' => $count])
                    <div class="col-sm-6 col-xl-3 mb-4">
                        <x-isp.stat-card :label="$status->label()" :icon="$statusIcons[$status->value]" :tone="$statusTones[$status->value]" :value="$number($count)" />
                    </div>
                @endforeach
            </div>

            @if ($customers['byBranch'] !== [])
                <h3 class="isp-section-title h6">Per cabang</h3>
                <div class="row">
                    @foreach ($customers['byBranch'] as ['name' => $branchName, 'count' => $count])
                        <div class="col-sm-6 col-xl-4 mb-4">
                            <x-isp.stat-card :label="$branchName" icon="store" tone="info" :value="$number($count)"
                                :hint="$customers['total'] > 0 ? round($count / $customers['total'] * 100).'% dari semua pelanggan' : null" />
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if ($core !== null)
        <section class="mb-4" aria-labelledby="dashboard-core-heading">
            <h2 class="isp-section-title" id="dashboard-core-heading">Data ISP</h2>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <x-isp.shortcut :href="route('settings.branches.index')" label="Cabang" :value="$number($core['branches'])" icon="store" tone="info" />
                </div>
                <div class="col-md-4 mb-3">
                    <x-isp.shortcut :href="route('settings.areas.index')" label="Area layanan" :value="$number($core['areas'])" icon="location_on" tone="warning" />
                </div>
                <div class="col-md-4 mb-3">
                    <x-isp.shortcut :href="route('settings.users.index')" label="Pengguna aktif" :value="$number($core['activeUsers'])" icon="group" tone="success" />
                </div>
            </div>
        </section>
    @endif

</x-layouts.admin>
