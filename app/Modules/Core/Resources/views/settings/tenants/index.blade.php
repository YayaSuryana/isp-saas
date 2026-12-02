<x-layouts.admin title="Tenant">
    <x-isp.page-header title="Settings" description="Data inti ISP: cabang, area, pengguna, dan parameter." />
    @include('core::settings._nav')

    <x-isp.table title="Tenant" description="Setiap ISP yang memakai platform, dengan plan dan batasnya." :paginator="$tenants"
        empty-title="Tidak ada tenant" :empty-text="$search !== '' ? 'Tidak ada tenant dengan nama itu.' : 'Belum ada ISP yang terdaftar.'">
        <x-slot:actions>
            @can('create', App\Modules\Core\Models\Tenant::class)
                <a href="{{ route('settings.tenants.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah tenant</a>
            @endcan
        </x-slot:actions>
        <x-slot:toolbar>
            @include('core::settings._search', ['placeholder' => 'Cari nama tenant'])
        </x-slot:toolbar>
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
                    <span class="isp-table__name">{{ $tenant->name }}</span>
                    @if ($tenant->domain)
                        <span class="isp-table__sub">{{ $tenant->domain }}</span>
                    @endif
                </td>
                <td>{{ $tenant->plan }}</td>
                <td class="text-right isp-num">{{ number_format($tenant->max_customers, 0, ',', '.') }}</td>
                <td class="text-right isp-num">{{ number_format($tenant->max_routers, 0, ',', '.') }}</td>
                <td class="isp-num">{{ $tenant->expired_at?->translatedFormat('j M Y') ?? '–' }}</td>
                <td>
                    @if (! $tenant->is_active)
                        <x-isp.badge status="danger">Nonaktif</x-isp.badge>
                    @elseif ($tenant->isExpired())
                        <x-isp.badge status="warning">Kedaluwarsa</x-isp.badge>
                    @else
                        <x-isp.badge status="success">Aktif</x-isp.badge>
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
