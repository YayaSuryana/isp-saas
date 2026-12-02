<x-layouts.admin title="Router">
    <x-isp.page-header title="Router" description="Router MikroTik per cabang: koneksi API, profil PPP, IP pool, dan pendaftaran ke RADIUS.">
        @canany(['network.create', 'network.update'])
            <x-slot:actions>
                @can('network.update')
                    <form method="POST" action="{{ route('services.radius-sync') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary"><x-isp.icon name="sensors" />Sinkron RADIUS</button>
                    </form>
                @endcan
                @can('network.create')
                    <a href="{{ route('services.routers.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah router</a>
                @endcan
            </x-slot:actions>
        @endcanany
    </x-isp.page-header>
    <x-isp.flash />

    <div class="row">
        <div class="col-md-4 mb-4"><x-isp.stat-card label="Router" icon="router" :value="(string) $stats['routers']" /></div>
        <div class="col-md-4 mb-4"><x-isp.stat-card label="Terhubung saat tes terakhir" icon="sensors" tone="success" :value="$stats['online'].' dari '.$stats['routers']" /></div>
        <div class="col-md-4 mb-4"><x-isp.stat-card label="Layanan PPPoE aktif" icon="lan" tone="info" :value="number_format($stats['activeServices'], 0, ',', '.')" /></div>
    </div>

    <x-isp.table title="Daftar router" :description="$routers->count().' router'" :empty="$routers->isEmpty()"
        empty-title="Belum ada router" empty-text="Tambahkan router MikroTik pertama agar layanan pelanggan bisa dibuat.">
        <x-slot:head>
            <th scope="col">Router</th>
            <th scope="col">Cabang / area</th>
            <th scope="col">Alamat API</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-right">Profil</th>
            <th scope="col" class="text-right">Layanan</th>
            <th scope="col">RADIUS</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>
        @foreach ($routers as $router)
            <tr>
                <td>
                    <div class="isp-cell-identity">
                        <span class="isp-tile isp-tile--sm"><x-isp.icon name="router" /></span>
                        <div>
                            <a href="{{ route('services.routers.show', $router) }}" class="isp-table__name text-nowrap">{{ $router->name }}</a>
                            <span class="isp-table__sub">{{ $router->stats['identity'] ?? 'Identitas belum dibaca' }}</span>
                        </div>
                    </div>
                </td>
                <td>{{ $branches[$router->branch_id] ?? '–' }}<span class="isp-table__sub">{{ $areas[$router->area_id] ?? '–' }}</span></td>
                <td class="isp-num">{{ $router->ip_address }}:{{ $router->api_port }}</td>
                <td>
                    @include('network::routers._status', ['status' => $router->status, 'tested' => $router->last_ping_at !== null])
                    <span class="isp-table__sub isp-num">{{ $router->last_ping_at?->translatedFormat('j M Y H:i') ?? '–' }}</span>
                </td>
                <td class="text-right isp-num">{{ $router->profiles_count }}</td>
                <td class="text-right isp-num">{{ $counts[$router->id]['active'] ?? 0 }}<span class="isp-table__sub">dari {{ $counts[$router->id]['running'] ?? 0 }} berjalan</span></td>
                <td>
                    @if (isset($registered[$router->id]))
                        <x-isp.badge status="success">Terdaftar</x-isp.badge>
                    @else
                        <x-isp.badge status="warning">Belum terdaftar</x-isp.badge>
                    @endif
                </td>
                <td class="text-right">
                    <div class="isp-row-actions">
                        <x-isp.icon-link :href="route('services.routers.show', $router)" icon="router" :label="'Lihat '.$router->name" />
                        @can('network.update')
                            <x-isp.icon-link :href="route('services.routers.edit', $router)" icon="edit" :label="'Ubah '.$router->name" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
