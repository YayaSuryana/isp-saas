@php
    $stats = $router->stats ?? [];
    $gigabytes = fn (?int $bytes) => $bytes === null ? '–' : number_format($bytes / 1073741824, 1, ',', '.').' GB';
    $uptime = function (?int $seconds): string {
        if ($seconds === null) {
            return '–';
        }

        return intdiv($seconds, 86400).' hari '.intdiv($seconds % 86400, 3600).' jam';
    };
    $online = $router->status === 'online';
@endphp
<x-layouts.admin :title="$router->name">
    <x-isp.page-header :title="$router->name" :description="$router->ip_address.':'.$router->api_port.' · '.$branchName.' · '.$areaName">
        <x-slot:actions>
            <a href="{{ route('services.index') }}" class="btn btn-outline-secondary"><x-isp.icon name="arrow_back" />Daftar</a>
            @can('network.update')
                <a href="{{ route('services.routers.edit', $router) }}" class="btn btn-outline-secondary"><x-isp.icon name="edit" />Ubah</a>
            @endcan
            <form method="POST" action="{{ route('services.routers.test', $router) }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-primary"><x-isp.icon name="sensors" />Tes koneksi</button>
            </form>
        </x-slot:actions>
    </x-isp.page-header>
    <x-isp.flash />

    <div class="alert alert-warning" role="note">
        Driver MikroTik belum terpasang (<code>INTEGRATION_ROUTER_DRIVER={{ config('integrations.router.driver') }}</code>). Tes koneksi dan sinkron memakai data contoh, bukan router sungguhan.
    </div>

    <div class="row">
        <div class="col-sm-6 col-xl-3 mb-4">
            <section class="isp-stat-card">
                <div class="isp-stat-card__head"><span @class(['isp-tile', 'isp-tile--success' => $online, 'isp-tile--danger' => $router->status === 'offline'])><x-isp.icon name="sensors" /></span><h2 class="isp-stat-card__label h6">Koneksi API</h2></div>
                <p class="isp-stat-card__value isp-stat-card__value--sm">@include('network::routers._status', ['status' => $router->status, 'tested' => $router->last_ping_at !== null])</p>
                <p class="isp-stat-card__hint">{{ $router->last_ping_at ? 'Dites '.$router->last_ping_at->translatedFormat('j M Y H:i') : 'Belum pernah dites' }}{{ isset($stats['latency_ms']) ? ' · '.$stats['latency_ms'].' ms' : '' }}</p>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="CPU" icon="speed" tone="info" :value="isset($stats['cpu_percent']) ? $stats['cpu_percent'].'%' : null" empty-text="Belum ada data" :hint="$stats['board'] ?? null" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Memori terpakai" icon="memory" tone="warning"
                :value="isset($stats['memory_total']) ? $gigabytes($stats['memory_total'] - $stats['memory_free']).' / '.$gigabytes($stats['memory_total']) : null" empty-text="Belum ada data" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Uptime" icon="schedule" tone="success" :value="isset($stats['uptime_seconds']) ? $uptime($stats['uptime_seconds']) : null" empty-text="Belum ada data"
                :hint="isset($stats['version']) ? 'RouterOS '.$stats['version'] : null" />
        </div>
    </div>
    @if (isset($stats['error']))
        <div class="alert alert-danger" role="alert">Tes terakhir gagal: {{ $stats['error'] }}</div>
    @endif

    <div class="isp-detail">
        <x-isp.table title="Profil PPP" :description="$profiles->where('is_active', true)->count().' aktif · dipakai layanan dan grup RADIUS'" :empty="$profiles->isEmpty()"
            empty-title="Belum ada profil" empty-text="Sinkronkan dari router untuk membaca profil PPP.">
            @can('network.update')
                <x-slot:actions>
                    <form method="POST" action="{{ route('services.routers.sync', $router) }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary"><x-isp.icon name="sync" />Sinkron dari router</button>
                    </form>
                </x-slot:actions>
            @endcan
            <x-slot:head>
                <th scope="col">Nama</th>
                <th scope="col">ID MikroTik</th>
                <th scope="col">Local / remote address</th>
                <th scope="col">Rate limit</th>
                <th scope="col">Status</th>
            </x-slot:head>
            @foreach ($profiles as $profile)
                <tr>
                    <td class="isp-table__name">{{ $profile->name }}</td>
                    <td class="isp-num">{{ $profile->mikrotik_id ?? '–' }}</td>
                    <td class="isp-num">{{ $profile->local_address ?? '–' }}<span class="isp-table__sub">{{ $profile->remote_address ?? '–' }}</span></td>
                    <td class="isp-num">{{ $profile->rate_limit ?? '–' }}</td>
                    <td>
                        @if ($profile->is_active)
                            <x-isp.badge status="success" :dot="true">Aktif</x-isp.badge>
                        @else
                            <x-isp.badge :dot="true">Tidak ada di router</x-isp.badge>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-isp.table>

        <x-isp.table title="IP pool" :description="$pools->count().' pool'" :empty="$pools->isEmpty()"
            empty-title="Belum ada IP pool" empty-text="Sinkronkan dari router untuk membaca IP pool.">
            <x-slot:head>
                <th scope="col">Nama</th>
                <th scope="col">Rentang</th>
                <th scope="col">Pool berikutnya</th>
            </x-slot:head>
            @foreach ($pools as $pool)
                <tr>
                    <td class="isp-table__name">{{ $pool->name }}</td>
                    <td class="isp-num">{{ $pool->ranges }}</td>
                    <td>{{ $pool->next_pool ?? '–' }}</td>
                </tr>
            @endforeach
        </x-isp.table>

        <section class="isp-panel" aria-labelledby="radius-heading">
            <div class="isp-panel__head">
                <div>
                    <h2 class="isp-panel__title" id="radius-heading">Pendaftaran RADIUS</h2>
                    <p class="isp-panel__description">FreeRADIUS menerima permintaan router ini berdasarkan IP-nya. Setelah router baru atau IP berubah, restart FreeRADIUS.</p>
                </div>
                @if ($nas)
                    <x-isp.badge status="success">Terdaftar</x-isp.badge>
                @else
                    <x-isp.badge status="warning">Belum terdaftar</x-isp.badge>
                @endif
            </div>
            <dl class="isp-facts">
                <div><dt>NAS / IP klien</dt><dd class="isp-num">{{ $nas->nasname ?? '–' }}</dd></div>
                <div><dt>Layanan berjalan</dt><dd class="isp-num">{{ $serviceCounts['running'] }} ({{ $serviceCounts['active'] }} aktif)</dd></div>
                <div>
                    <dt>Secret RADIUS</dt>
                    <dd>
                        @if ($nas && auth()->user()->can('network.update'))
                            <details class="isp-secret">
                                <summary>Tampilkan</summary>
                                <code class="isp-code isp-code--large">{{ $nas->secret }}</code>
                            </details>
                        @elseif ($nas)
                            <span class="text-muted">Hanya untuk pengelola jaringan</span>
                        @else
                            –
                        @endif
                    </dd>
                </div>
                <div><dt>Perintah restart</dt><dd><code class="isp-code">docker compose --profile radius restart freeradius</code></dd></div>
            </dl>
            @can('network.delete')
                <div class="isp-form__actions justify-content-start">
                    <x-isp.confirm-delete :id="'delete-router-'.$router->id" :name="$router->name" label="Hapus router"
                        :action="route('services.routers.destroy', $router)" title="Hapus router?"
                        text="Router dikeluarkan dari RADIUS. Hanya bisa bila tidak ada layanan yang belum berhenti di router ini." />
                    <span class="text-muted small">Hapus router (hanya bila tidak ada layanan berjalan)</span>
                </div>
            @endcan
        </section>
    </div>
</x-layouts.admin>
