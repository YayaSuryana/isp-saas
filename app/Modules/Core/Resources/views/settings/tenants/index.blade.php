<x-layouts.admin title="Tenant">
    <x-isp.page-header title="Tenant" description="Setiap ISP yang memakai platform, dengan plan dan batasnya. Hanya untuk Superadmin.">
        @can('create', App\Modules\Core\Models\Tenant::class)
            <x-slot:actions>
                <a href="{{ route('settings.tenants.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah tenant</a>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    @include('core::settings._nav')

    <x-isp.table title="Daftar tenant" :description="$tenants->total().' ISP'" :paginator="$tenants"
        empty-title="Tidak ada tenant" :empty-text="$search !== '' ? 'Tidak ada tenant dengan nama itu.' : 'Belum ada ISP yang terdaftar.'">
        <x-slot:actions>
            @include('core::settings._search', ['placeholder' => 'Cari nama tenant'])
        </x-slot:actions>
        <x-slot:head>
            <th scope="col">Nama</th>
            <th scope="col">Plan</th>
            <th scope="col" class="text-right">Maks. pelanggan</th>
            <th scope="col" class="text-right">Maks. router</th>
            <th scope="col">Berlaku sampai</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>

        @foreach ($tenants as $tenant)
            <tr>
                <td>
                    <div class="isp-cell-identity">
                        <span class="isp-tile isp-tile--sm"><x-isp.icon name="domain" /></span>
                        <div>
                            <span class="isp-table__name">{{ $tenant->name }}</span>
                            @if ($tenant->domain)
                                <span class="isp-table__sub">{{ $tenant->domain }}</span>
                            @endif
                        </div>
                    </div>
                </td>
                <td><x-isp.badge status="method">{{ $tenant->plan }}</x-isp.badge></td>
                <td class="text-right isp-num">{{ number_format($tenant->max_customers, 0, ',', '.') }}</td>
                <td class="text-right isp-num">{{ number_format($tenant->max_routers, 0, ',', '.') }}</td>
                <td class="isp-num">{{ $tenant->expired_at?->translatedFormat('j M Y') ?? 'Tanpa batas' }}</td>
                <td>
                    @if (! $tenant->is_active)
                        <x-isp.badge status="danger" :dot="true">Nonaktif</x-isp.badge>
                    @elseif ($tenant->isExpired())
                        <x-isp.badge status="warning" :dot="true">Kedaluwarsa</x-isp.badge>
                    @else
                        <x-isp.badge status="success" :dot="true">Aktif</x-isp.badge>
                    @endif
                </td>
                <td class="text-right">
                    <div class="isp-row-actions">
                        @can('update', $tenant)
                            <x-isp.icon-link :href="route('settings.tenants.edit', $tenant)" icon="edit" :label="'Ubah '.$tenant->name" />
                        @endcan
                        @can('delete', $tenant)
                            <x-isp.confirm-delete :id="'delete-tenant-'.$tenant->id" :name="$tenant->name"
                                :action="route('settings.tenants.destroy', $tenant)" title="Hapus tenant?"
                                text="Semua pengguna tenant ini tidak bisa masuk lagi. Datanya tetap tersimpan." />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
