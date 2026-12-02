<x-layouts.admin title="Perangkat ONT">
    <x-isp.page-header title="Perangkat ONT" description="ONT pelanggan yang terdaftar di GenieACS (TR-069): status, ubah Wi-Fi, dan reboot jarak jauh.">
        @can('device.update')
            <x-slot:actions>
                <form method="POST" action="{{ route('devices.sync') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary"><x-isp.icon name="sync" />Sinkron dari GenieACS</button>
                </form>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    <x-isp.flash />

    <div class="row">
        @foreach ([['total', 'ONT terdaftar', 'router', null, null], ['online', 'Online', 'wifi', 'success', 'online'], ['offline', 'Offline', 'wifi_off', 'danger', 'offline']] as [$key, $label, $icon, $tone, $filter])
            <div class="col-md-4 mb-4">
                @if ($filter)
                    <a href="{{ route('devices.index', array_filter(['status' => $state === $filter ? null : $filter, 'q' => $search ?: null])) }}"
                        @class(['isp-stat-link', 'is-active' => $state === $filter]) @if ($state === $filter) aria-current="true" @endif>
                        <x-isp.stat-card :label="$label" :icon="$icon" :tone="$tone" :value="number_format($stats[$key], 0, ',', '.')" />
                    </a>
                @else
                    <x-isp.stat-card :label="$label" :icon="$icon" :value="number_format($stats[$key], 0, ',', '.')" />
                @endif
            </div>
        @endforeach
    </div>

    <x-isp.table title="Daftar ONT" :description="$devices->total().' perangkat'.($state ? ' · '.ucfirst($state) : '').' · online bila inform terakhir dalam '.config('integrations.acs.genieacs.online_within_minutes').' menit'" :paginator="$devices"
        empty-title="Tidak ada ONT" :empty-text="$search !== '' || $state ? 'Tidak ada ONT yang cocok dengan pencarian atau saringan ini.' : 'ONT muncul setelah melapor ke GenieACS dan username PPPoE-nya cocok dengan layanan pelanggan.'">
        <x-slot:actions>
            <form method="GET" action="{{ route('devices.index') }}" class="isp-table-filter" role="search">
                @if ($state)
                    <input type="hidden" name="status" value="{{ $state }}">
                @endif
                <div class="isp-table-search">
                    <label for="device-search" class="sr-only">Cari ONT</label>
                    <x-isp.icon name="search" />
                    <input type="search" id="device-search" name="q" value="{{ $search }}" class="form-control" placeholder="Serial, MAC, pelanggan">
                </div>
            </form>
        </x-slot:actions>
        <x-slot:head>
            <th scope="col">Perangkat</th>
            <th scope="col">Pelanggan</th>
            <th scope="col">MAC</th>
            <th scope="col">Software</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>
        @foreach ($devices as $device)
            @php($customer = $customers[$device->customer_id] ?? null)
            <tr>
                <td>
                    <div class="isp-cell-identity">
                        <span class="isp-tile isp-tile--sm"><x-isp.icon name="router" /></span>
                        <div>
                            <a href="{{ route('devices.show', $device) }}" class="isp-table__name text-nowrap">{{ trim($device->vendor.' '.$device->product_class) ?: 'ONT' }}</a>
                            <span class="isp-table__sub isp-num">{{ $device->serial_number }}</span>
                        </div>
                    </div>
                </td>
                <td>
                    {{ $customer['name'] ?? '–' }}
                    <span class="isp-table__sub">{{ $customer['code'] ?? '' }}{{ isset($usernames[$device->internet_service_id]) ? ' · '.$usernames[$device->internet_service_id] : '' }}</span>
                </td>
                <td class="isp-num text-nowrap">{{ $device->mac_address ? strtoupper($device->mac_address) : '–' }}</td>
                <td class="isp-num">{{ $device->software_version ?? '–' }}</td>
                <td>
                    @include('device::devices._status', ['online' => $device->isOnline()])
                    <span class="isp-table__sub">{{ $device->last_inform_at?->locale('id')->diffForHumans() ?? 'Belum pernah inform' }}</span>
                </td>
                <td class="text-right">
                    <div class="isp-row-actions">
                        <x-isp.icon-link :href="route('devices.show', $device)" icon="router" :label="'Lihat '.$device->serial_number" />
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
