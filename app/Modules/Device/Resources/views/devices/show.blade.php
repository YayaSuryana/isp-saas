@php
    $model = trim($device->vendor.' '.$device->product_class) ?: 'ONT';
    $uptime = $status?->uptimeSeconds === null ? null
        : sprintf('%d hari, %s', intdiv($status->uptimeSeconds, 86400), gmdate('H:i:s', $status->uptimeSeconds % 86400));
    $canConfigure = auth()->user()->can('device.ont.configure');
    $canReboot = auth()->user()->can('device.ont.reboot');
@endphp
<x-layouts.admin :title="$model.' · '.$device->serial_number">
    <x-isp.page-header :title="$model" :description="$device->serial_number.' · '.$customer['name']">
        <x-slot:actions>
            <a href="{{ route('devices.index') }}" class="btn btn-outline-secondary"><x-isp.icon name="arrow_back" />Daftar</a>
        </x-slot:actions>
    </x-isp.page-header>
    <x-isp.flash />
    @error('ont')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if ($statusError)
        <div class="alert alert-warning" role="alert">Status langsung tidak bisa dibaca ({{ $statusError }}). Yang tampil adalah data sinkron terakhir.</div>
    @endif

    <div class="row">
        <div class="col-xl-7 mb-4">
            <section class="isp-panel isp-ont" aria-labelledby="ont-heading">
                <div class="isp-ont__head">
                    <p class="isp-ont__eyebrow">Auto Configuration Server (ACS)</p>
                    <h2 class="isp-panel__title" id="ont-heading">Manajemen perangkat</h2>
                    <div class="isp-ont__state">
                        @include('device::devices._status', ['online' => $online])
                        <span class="text-muted">Pembaruan ACS terakhir: <strong>{{ $lastInformAt ? \Illuminate\Support\Carbon::instance($lastInformAt)->locale('id')->diffForHumans() : 'belum pernah' }}</strong></span>
                    </div>
                </div>

                <div class="isp-ont__body">
                    <div class="isp-ont__device">
                        <div class="isp-ont__hero">
                            <span class="isp-tile isp-ont__icon"><x-isp.icon name="router" /></span>
                            <div>
                                <p class="isp-ont__label">Model perangkat</p>
                                <p class="isp-ont__model">{{ $model }}</p>
                                <p class="isp-ont__label mb-0">Optical Network Terminal{{ $device->software_version ? ' · software '.$device->software_version : '' }}</p>
                            </div>
                        </div>
                        <dl class="isp-ont__rows">
                            <div><dt>Serial number</dt><dd class="isp-num">{{ $device->serial_number }}</dd></div>
                            <div><dt>MAC address</dt><dd class="isp-num">{{ $device->mac_address ? strtoupper($device->mac_address) : '–' }}</dd></div>
                            <div><dt>Uptime</dt><dd class="isp-num">{{ $uptime ?? '–' }}</dd></div>
                        </dl>
                    </div>

                    <div class="isp-ont__wifi">
                        <p class="isp-ont__band"><x-isp.icon name="wifi" />Wi-Fi</p>
                        <p class="isp-ont__ssid">{{ $status?->ssid ?? 'SSID belum terbaca' }}</p>
                        <p class="isp-ont__label mb-0">Password tidak pernah ditampilkan; ganti lewat tombol di bawah.</p>
                    </div>

                    @if ($canConfigure || $canReboot)
                        <p class="isp-ont__eyebrow isp-ont__eyebrow--muted">Aksi jaringan (TR-069)</p>
                        <div class="isp-ont__actions">
                            @if ($canReboot)
                                <button type="button" class="btn btn-outline-secondary" data-toggle="modal" data-target="#reboot-modal"><x-isp.icon name="restart_alt" />Reboot ONT</button>
                            @endif
                            @if ($canConfigure)
                                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#wifi-modal"><x-isp.icon name="wifi_password" />Ganti Wi-Fi</button>
                            @endif
                        </div>
                        @unless ($online)
                            <p class="isp-ont__label mt-2 mb-0">Perangkat offline: perintah diantre dan dijalankan GenieACS saat perangkat terhubung lagi.</p>
                        @endunless
                    @endif
                </div>
            </section>
        </div>

        <div class="col-xl-5 mb-4">
            <section class="isp-panel" aria-labelledby="customer-heading">
                <div class="isp-panel__head">
                    <div>
                        <h2 class="isp-panel__title" id="customer-heading">Pelanggan</h2>
                        <p class="isp-panel__description">Ditautkan lewat username PPPoE yang tersimpan di ONT.</p>
                    </div>
                </div>
                <dl class="isp-facts">
                    <div>
                        <dt>Nama</dt>
                        <dd>
                            @can('customer.view')
                                <a href="{{ route('customers.show', $device->customer_id) }}">{{ $customer['name'] }}</a>
                            @else
                                {{ $customer['name'] }}
                            @endcan
                        </dd>
                    </div>
                    <div><dt>ID pelanggan</dt><dd class="isp-num">{{ $customer['code'] }}</dd></div>
                    <div><dt>Username PPPoE</dt><dd class="isp-num">{{ $username ?? '–' }}</dd></div>
                </dl>
            </section>

            <section class="isp-panel mt-4" aria-labelledby="acs-heading">
                <div class="isp-panel__head">
                    <div>
                        <h2 class="isp-panel__title" id="acs-heading">Data GenieACS</h2>
                        <p class="isp-panel__description">Disalin dari GenieACS setiap 10 menit.</p>
                    </div>
                </div>
                <dl class="isp-facts">
                    <div><dt>ID GenieACS</dt><dd class="isp-num">{{ $device->genieacs_id }}</dd></div>
                    <div><dt>Vendor</dt><dd>{{ $device->vendor ?? '–' }}</dd></div>
                    <div><dt>Versi software</dt><dd class="isp-num">{{ $device->software_version ?? '–' }}</dd></div>
                    <div><dt>Disinkronkan</dt><dd>{{ $device->updated_at?->translatedFormat('j M Y H:i') ?? '–' }}</dd></div>
                </dl>
            </section>
        </div>
    </div>

    @if ($canReboot)
        <x-isp.modal id="reboot-modal" title="Reboot ONT?" :subtitle="$model.' · '.$customer['name']" icon="restart_alt">
            <p class="mb-0">Koneksi internet dan Wi-Fi pelanggan putus selama ONT menyala ulang, biasanya 1–3 menit. Aksi ini dicatat di audit trail.</p>
            <form method="POST" action="{{ route('devices.reboot', $device) }}" id="reboot-form">
                @csrf
            </form>
            <x-slot:footer>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" form="reboot-form" class="btn btn-primary">Reboot sekarang</button>
            </x-slot:footer>
        </x-isp.modal>
    @endif

    @if ($canConfigure)
        <x-isp.modal id="wifi-modal" title="Ganti Wi-Fi" :subtitle="$model.' · '.$customer['name']" icon="wifi_password"
            :data-isp-autoshow="$errors->hasAny(['ssid', 'password']) ? 'true' : null">
            <form method="POST" action="{{ route('devices.wifi', $device) }}" id="wifi-form" novalidate>
                @csrf
                <x-isp.form.input name="ssid" label="Nama Wi-Fi (SSID)" :value="$status?->ssid" required maxlength="32" autocomplete="off" help="1 sampai 32 karakter." />
                <x-isp.form.input name="password" type="password" label="Password Wi-Fi baru" required minlength="8" maxlength="63" autocomplete="new-password" help="8 sampai 63 karakter. Perangkat pelanggan perlu tersambung ulang." />
                <x-isp.form.input name="password_confirmation" type="password" label="Ulangi password" required autocomplete="new-password" />
            </form>
            <x-slot:footer>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" form="wifi-form" class="btn btn-primary">Simpan Wi-Fi</button>
            </x-slot:footer>
        </x-isp.modal>
    @endif
</x-layouts.admin>
