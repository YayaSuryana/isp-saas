{{-- Empty dashboard (S2.4). Cards and table show data once the Billing and Wallet modules exist. --}}
<x-layouts.admin title="Dashboard">
    <x-isp.page-header
        title="Dashboard"
        description="Ringkasan penerimaan billing langganan, pelanggan korporat, dan mutasi deposit agen reseller." />

    <div class="row">
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Total Pendapatan Bulan Ini" icon="payments" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Tagihan Belum Lunas" icon="warning" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Saldo Mengendap Reseller" icon="account_balance_wallet" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Kolektibilitas Tagihan" icon="fact_check" />
        </div>
    </div>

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
