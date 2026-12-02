{{-- Vouchers of one batch (S3.7), printable for handing out to buyers. --}}
@use('App\Modules\Wallet\Services\VoucherStatus')
@php
    $rupiah = function (string $amount): string {
        [$whole, $cents] = explode('.', bcadd($amount, '0', 2));

        return 'Rp'.number_format((int) $whole, 0, ',', '.').($cents === '00' ? '' : ','.$cents);
    };
    $tones = ['unused' => 'success', 'used' => 'info', 'expired' => null];
@endphp
<x-layouts.admin :title="'Batch Voucher #'.$batch->id">
    <x-isp.page-header :title="'Batch Voucher #'.$batch->id"
        :description="($profile?->name ?? 'Profil terhapus').' · '.$batch->qty.' voucher · '.$rupiah((string) $batch->getRawOriginal('total_price')).' · '.$batch->created_at->translatedFormat('j M Y H:i')">
        <x-slot:actions>
            <a href="{{ route('billing.wallet.index', array_filter(['wallet' => $wallet?->id])) }}" class="btn btn-outline-secondary"><x-isp.icon name="arrow_back" />Kembali</a>
            <button type="button" class="btn btn-primary" onclick="window.print()"><x-isp.icon name="print" />Cetak</button>
        </x-slot:actions>
    </x-isp.page-header>

    <x-isp.table title="Daftar Voucher" :description="($wallet?->code ?? '').' · masa berlaku '.($profile ? intdiv($profile->validity_minutes, 60).' jam sejak pertama dipakai' : '–')" :empty="$vouchers->isEmpty()" empty-title="Batch tanpa voucher">
        <x-slot:head>
            <th scope="col">No.</th>
            <th scope="col">Username</th>
            <th scope="col">Password</th>
            <th scope="col">Status</th>
            <th scope="col">Pertama dipakai</th>
        </x-slot:head>
        @foreach ($vouchers as $voucher)
            @php($status = VoucherStatus::from($voucher->status))
            <tr>
                <td class="isp-num">{{ $loop->iteration }}</td>
                <td><code class="isp-code isp-code--large">{{ $voucher->username }}</code></td>
                <td><code class="isp-code isp-code--large">{{ $voucher->password }}</code></td>
                <td><x-isp.badge :status="$tones[$status->value]" :dot="true">{{ $status->label() }}</x-isp.badge></td>
                <td class="isp-num">{{ $voucher->used_at?->translatedFormat('j M Y H:i') ?? '–' }}</td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
