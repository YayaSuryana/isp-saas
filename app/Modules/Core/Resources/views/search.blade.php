<x-layouts.admin title="Pencarian">
    <x-isp.page-header title="Pencarian" />
    <div class="isp-panel">
        <x-isp.empty-state title="Pencarian belum tersedia" icon="search_off">
            @if (filled(request('q')))
                Kata kunci "{{ request('q') }}" belum bisa dicari.
            @endif
            Pencarian invoice, pelanggan, dan ASN dibuat bersama modul Customer dan Billing.
        </x-isp.empty-state>
    </div>
</x-layouts.admin>
