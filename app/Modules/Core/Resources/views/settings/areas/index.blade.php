<x-layouts.admin title="Area">
    <x-isp.page-header title="Settings" description="Data inti ISP: cabang, area, pengguna, dan parameter." />
    @include('core::settings._nav')

    <x-isp.table title="Area" description="Wilayah layanan per cabang. Sub-area tampil menjorok di bawah induknya." :empty="$rows === []"
        empty-title="Tidak ada area" :empty-text="$branchId ? 'Cabang ini belum punya area.' : 'Tambahkan area pertama untuk memetakan wilayah layanan.'">
        <x-slot:actions>
            @can('core.create')
                <a href="{{ route('settings.areas.create', array_filter(['branch' => $branchId])) }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah area</a>
            @endcan
        </x-slot:actions>
        @if ($branches->count() > 1)
            <x-slot:toolbar>
                <form method="GET" action="{{ route('settings.areas.index') }}" class="d-flex flex-wrap align-items-end">
                    <div class="form-group mr-2">
                        <label for="area-branch-filter" class="sr-only">Cabang</label>
                        <select id="area-branch-filter" name="branch" class="custom-select">
                            <option value="">Semua cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline-secondary">Tampilkan</button>
                </form>
            </x-slot:toolbar>
        @endif
        <x-slot:head>
            <th scope="col">Area</th>
            <th scope="col">Cabang</th>
            <th scope="col" class="text-right">Sub-area</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>

        @foreach ($rows as ['area' => $area, 'depth' => $depth])
            <tr>
                <td class="isp-tree-cell" style="--depth: {{ $depth }}">
                    @if ($depth > 0)
                        <span class="isp-tree-cell__branch" aria-hidden="true">└</span><span class="sr-only">Sub-area tingkat {{ $depth }}:</span>
                    @endif
                    <span class="isp-table__name">{{ $area->name }}</span>
                    <span class="isp-table__sub isp-num">{{ $area->code }}</span>
                </td>
                <td>{{ $area->branch?->name ?? '–' }}</td>
                <td class="text-right isp-num">{{ $area->children_count }}</td>
                <td>
                    @if ($area->is_active)
                        <x-isp.badge status="success">Aktif</x-isp.badge>
                    @else
                        <x-isp.badge>Nonaktif</x-isp.badge>
                    @endif
                </td>
                <td class="text-right">
                    <div class="isp-row-actions">
                    @can('core.update')
                        <x-isp.icon-link :href="route('settings.areas.edit', $area)" icon="edit" :label="'Ubah '.$area->name" />
                    @endcan
                    @can('core.delete')
                        <x-isp.confirm-delete :id="'delete-area-'.$area->id" :name="$area->name"
                            :action="route('settings.areas.destroy', $area)" title="Hapus area?" />
                    @endcan
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
