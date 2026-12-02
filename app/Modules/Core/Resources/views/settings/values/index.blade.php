<x-layouts.admin title="Parameter">
    <x-isp.page-header title="Settings" description="Data inti ISP: cabang, area, pengguna, dan parameter." />
    @include('core::settings._nav')

    <x-isp.table title="Parameter" description="Nilai konfigurasi ISP, dikelompokkan per grup." :paginator="$settings"
        empty-title="Tidak ada parameter" :empty-text="$group !== '' ? 'Grup ini belum punya parameter.' : 'Belum ada parameter yang disimpan.'">
        <x-slot:actions>
            @can('core.create')
                <a href="{{ route('settings.values.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah parameter</a>
            @endcan
        </x-slot:actions>
        @if ($groups->count() > 1)
            <x-slot:toolbar>
                <form method="GET" action="{{ route('settings.values.index') }}" class="d-flex flex-wrap align-items-end">
                    <div class="form-group mr-2">
                        <label for="setting-group-filter" class="sr-only">Grup</label>
                        <select id="setting-group-filter" name="group" class="custom-select">
                            <option value="">Semua grup</option>
                            @foreach ($groups as $name)
                                <option value="{{ $name }}" @selected($group === $name)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline-secondary">Tampilkan</button>
                </form>
            </x-slot:toolbar>
        @endif
        <x-slot:head>
            <th scope="col">Grup</th>
            <th scope="col">Kunci</th>
            <th scope="col">Nilai</th>
            <th scope="col">Tipe</th>
            <th scope="col">Publik</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>

        @foreach ($settings as $setting)
            <tr>
                <td>{{ $setting->group }}</td>
                <td class="isp-num">{{ $setting->key }}</td>
                <td class="text-break">
                    @if ($setting->type === 'boolean')
                        {{ $setting->value === '1' ? 'Ya' : 'Tidak' }}
                    @else
                        {{ \Illuminate\Support\Str::limit($setting->value ?? '', 80) ?: '–' }}
                    @endif
                </td>
                <td>{{ App\Modules\Core\Http\Requests\SettingRequest::TYPES[$setting->type] ?? $setting->type }}</td>
                <td>{{ $setting->is_public ? 'Ya' : 'Tidak' }}</td>
                <td class="text-right">
                    <div class="isp-row-actions">
                    @can('core.update')
                        <x-isp.icon-link :href="route('settings.values.edit', $setting)" icon="edit" :label="'Ubah '.$setting->group.'.'.$setting->key" />
                    @endcan
                    @can('core.delete')
                        <x-isp.confirm-delete :id="'delete-setting-'.$setting->id" :name="$setting->group.'.'.$setting->key"
                            :action="route('settings.values.destroy', $setting)" title="Hapus parameter?"
                            text="Parameter ini dihapus permanen. Bagian aplikasi yang membacanya kembali memakai nilai bawaan." />
                    @endcan
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
