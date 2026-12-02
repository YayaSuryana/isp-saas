@use('App\Modules\Core\Http\Requests\SettingRequest')
<x-layouts.admin title="Parameter">
    <x-isp.page-header title="Parameter" description="Nilai konfigurasi ISP, dikelompokkan per grup.">
        @can('core.create')
            <x-slot:actions>
                <a href="{{ route('settings.values.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah parameter</a>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    @include('core::settings._nav')

    <x-isp.table title="Daftar parameter" :description="$settings->total().' parameter'" :paginator="$settings"
        empty-title="Tidak ada parameter" :empty-text="$group !== '' ? 'Grup ini belum punya parameter.' : 'Belum ada parameter yang disimpan.'">
        @if ($groups->count() > 1)
            <x-slot:actions>
                <form method="GET" action="{{ route('settings.values.index') }}" class="isp-table-filter">
                    <label for="setting-group-filter" class="sr-only">Grup</label>
                    <select id="setting-group-filter" name="group" class="custom-select" data-isp-autosubmit>
                        <option value="">Semua grup</option>
                        @foreach ($groups as $name)
                            <option value="{{ $name }}" @selected($group === $name)>{{ $name }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="btn btn-outline-secondary">Tampilkan</button></noscript>
                </form>
            </x-slot:actions>
        @endif
        <x-slot:head>
            <th scope="col">Kunci</th>
            <th scope="col">Nilai</th>
            <th scope="col">Tipe</th>
            <th scope="col">Publik</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>

        @foreach ($settings as $setting)
            <tr>
                <td>
                    <span class="isp-table__name isp-num">{{ $setting->key }}</span>
                    <span class="isp-table__sub">{{ $setting->group }}</span>
                </td>
                <td class="text-break">
                    @if ($setting->type === 'boolean')
                        {{ $setting->value === '1' ? 'Ya' : 'Tidak' }}
                    @else
                        <code class="isp-code">{{ \Illuminate\Support\Str::limit($setting->value ?? '', 80) ?: '–' }}</code>
                    @endif
                </td>
                <td><x-isp.badge>{{ SettingRequest::TYPES[$setting->type] ?? $setting->type }}</x-isp.badge></td>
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
