<x-layouts.admin title="Cabang">
    <x-isp.page-header title="Cabang" description="Kantor cabang ISP. Pengguna yang terikat cabang hanya melihat data cabangnya.">
        @can('create', App\Modules\Core\Models\Branch::class)
            <x-slot:actions>
                <a href="{{ route('settings.branches.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah cabang</a>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    @include('core::settings._nav')

    <x-isp.table title="Daftar cabang" :description="$branches->total().' cabang'" :paginator="$branches"
        empty-title="Tidak ada cabang" :empty-text="$search !== '' ? 'Tidak ada cabang dengan nama atau kode itu.' : 'Tambahkan cabang pertama untuk mulai membagi area dan pengguna.'">
        <x-slot:actions>
            @include('core::settings._search', ['placeholder' => 'Cari nama atau kode'])
        </x-slot:actions>
        <x-slot:head>
            <th scope="col">Cabang</th>
            <th scope="col">Kota</th>
            <th scope="col">Kontak</th>
            <th scope="col" class="text-right">Area</th>
            <th scope="col" class="text-right">Pengguna</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>

        @foreach ($branches as $branch)
            <tr>
                <td>
                    <div class="isp-cell-identity">
                        <span class="isp-tile isp-tile--sm isp-tile--info"><x-isp.icon name="store" /></span>
                        <div>
                            <span class="isp-table__name">{{ $branch->name }}</span>
                            @if ($branch->is_main)
                                <x-isp.badge status="info">Utama</x-isp.badge>
                            @endif
                            <span class="isp-table__sub isp-num">{{ $branch->code }}</span>
                        </div>
                    </div>
                </td>
                <td>{{ $branch->city ?? '–' }}</td>
                <td>
                    {{ $branch->phone ?? '–' }}
                    @if ($branch->email)
                        <span class="isp-table__sub">{{ $branch->email }}</span>
                    @endif
                </td>
                <td class="text-right isp-num">{{ $branch->areas_count }}</td>
                <td class="text-right isp-num">{{ $branch->users_count }}</td>
                <td>
                    @if ($branch->is_active)
                        <x-isp.badge status="success" :dot="true">Aktif</x-isp.badge>
                    @else
                        <x-isp.badge :dot="true">Nonaktif</x-isp.badge>
                    @endif
                </td>
                <td class="text-right">
                    <div class="isp-row-actions">
                        @can('update', $branch)
                            <x-isp.icon-link :href="route('settings.branches.edit', $branch)" icon="edit" :label="'Ubah '.$branch->name" />
                        @endcan
                        @can('delete', $branch)
                            <x-isp.confirm-delete :id="'delete-branch-'.$branch->id" :name="$branch->name"
                                :action="route('settings.branches.destroy', $branch)" title="Hapus cabang?" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
