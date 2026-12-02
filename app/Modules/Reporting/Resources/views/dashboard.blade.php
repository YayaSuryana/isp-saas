{{--
    Dashboard. Stat cards and the transaction table stay empty until the
    Billing and Wallet modules record data. Shortcuts show Core counts for
    users who may open Settings.
--}}
<x-layouts.admin title="Dashboard">
    <x-isp.page-header
        title="Dashboard"
        description="Ringkasan penerimaan billing langganan, pelanggan korporat, dan mutasi deposit agen reseller." />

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
                    <x-isp.shortcut :href="route('settings.branches.index')" label="Cabang" :value="number_format($core['branches'], 0, ',', '.')" icon="store" tone="info" />
                </div>
                <div class="col-md-4 mb-3">
                    <x-isp.shortcut :href="route('settings.areas.index')" label="Area layanan" :value="number_format($core['areas'], 0, ',', '.')" icon="location_on" tone="warning" />
                </div>
                <div class="col-md-4 mb-3">
                    <x-isp.shortcut :href="route('settings.users.index')" label="Pengguna aktif" :value="number_format($core['activeUsers'], 0, ',', '.')" icon="group" tone="success" />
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
