@use('App\Modules\Core\Rbac\RoleAssignment')
<x-layouts.admin title="Pengguna">
    <x-isp.page-header title="Pengguna" description="Akun panel admin. Pengguna tanpa cabang melihat seluruh ISP.">
        @can('core.create')
            <x-slot:actions>
                <a href="{{ route('settings.users.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah pengguna</a>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    @include('core::settings._nav')

    <x-isp.table title="Daftar pengguna" :description="$users->total().' akun'" :paginator="$users"
        empty-title="Tidak ada pengguna" :empty-text="$search !== '' ? 'Tidak ada pengguna dengan nama atau email itu.' : 'Belum ada pengguna.'">
        <x-slot:actions>
            @include('core::settings._search', ['placeholder' => 'Cari nama atau email'])
        </x-slot:actions>
        <x-slot:head>
            <th scope="col">Pengguna</th>
            <th scope="col">Peran</th>
            <th scope="col">Cabang / area</th>
            <th scope="col">Terakhir masuk</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>

        @foreach ($users as $user)
            <tr>
                <td>
                    <div class="isp-cell-identity">
                        <x-isp.avatar :name="$user->name" size="sm" />
                        <div>
                            <span class="isp-table__name">{{ $user->name }}</span>
                            <span class="isp-table__sub">{{ $user->email }}</span>
                        </div>
                    </div>
                </td>
                <td>
                    @forelse ($user->roles as $role)
                        <x-isp.badge status="method">{{ RoleAssignment::label($role) }}</x-isp.badge>
                    @empty
                        –
                    @endforelse
                </td>
                <td>
                    {{ $user->branch?->name ?? 'Semua cabang' }}
                    @if ($user->area)
                        <span class="isp-table__sub">{{ $user->area->name }}</span>
                    @endif
                </td>
                <td class="isp-num">{{ $user->last_login_at?->translatedFormat('j M Y H:i') ?? 'Belum pernah' }}</td>
                <td>
                    @if ($user->is_active)
                        <x-isp.badge status="success" :dot="true">Aktif</x-isp.badge>
                    @else
                        <x-isp.badge :dot="true">Nonaktif</x-isp.badge>
                    @endif
                </td>
                <td class="text-right">
                    <div class="isp-row-actions">
                        @can('update', $user)
                            <x-isp.icon-link :href="route('settings.users.edit', $user)" icon="edit" :label="'Ubah '.$user->name" />
                        @endcan
                        @can('changeStatus', $user)
                            <form method="POST" action="{{ route($user->is_active ? 'settings.users.deactivate' : 'settings.users.activate', $user) }}">
                                @csrf
                                @method('PATCH')
                                @php($statusLabel = $user->is_active ? 'Nonaktifkan' : 'Aktifkan')
                                <button type="submit" @class(['isp-icon-btn', 'isp-icon-btn--danger' => $user->is_active, 'isp-icon-btn--success' => ! $user->is_active]) title="{{ $statusLabel }}">
                                    <x-isp.icon :name="$user->is_active ? 'person_off' : 'how_to_reg'" />
                                    <span class="sr-only">{{ $statusLabel }} {{ $user->name }}</span>
                                </button>
                            </form>
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
