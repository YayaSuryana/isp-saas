{{--
    Dashboard. Customer counts (S2.7) for users with customer.view; Core
    shortcuts for users who may open Settings. Billing stat cards and the
    transaction table stay empty until the Billing and Wallet modules
    record data.
--}}
@php
    $statusTones = ['pending' => 'info', 'active' => 'success', 'isolated' => 'warning', 'terminated' => 'danger'];
    $statusIcons = ['pending' => 'construction', 'active' => 'how_to_reg', 'isolated' => 'warning', 'terminated' => 'person_off'];
    $number = fn (int $value): string => number_format($value, 0, ',', '.');
@endphp
<x-layouts.admin title="Dashboard">
    <x-isp.page-header
        title="Dashboard"
        description="Ringkasan penerimaan billing langganan, pelanggan korporat, dan mutasi deposit agen reseller." />

    @if ($openAlerts > 0)
        <div class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between" role="status">
            <span><x-isp.icon name="notification_important" /> {{ $openAlerts }} peringatan sistem belum ditindaklanjuti.</span>
            <a href="{{ route('system-status.index') }}" class="btn btn-sm btn-danger">Buka System Status</a>
        </div>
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

    <h2 class="isp-section-title">Keuangan</h2>
    <div class="row">
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Total Pendapatan Bulan Ini" icon="payments" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Tagihan Belum Lunas" icon="warning" tone="danger" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Saldo Mengendap Reseller" icon="account_balance_wallet" tone="warning" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Kolektibilitas Tagihan" icon="fact_check" tone="success" />
        </div>
    </div>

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

    <x-isp.table
        title="Aktivitas Transaksi Masuk Terkini"
        description="Mutasi kasir, QRIS, dan virtual account yang sudah terverifikasi."
        :empty="true"
        empty-title="Belum ada pembayaran"
        empty-text="Pembayaran tampil di sini setelah modul Billing mencatat transaksi.">
        <x-slot:head>
            <th scope="col">Waktu</th>
            <th scope="col">Invoice ID</th>
            <th scope="col">Pelanggan</th>
            <th scope="col">Paket</th>
            <th scope="col">Metode Pembayaran</th>
            <th scope="col" class="text-right">Nominal</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>
    </x-isp.table>
</x-layouts.admin>
