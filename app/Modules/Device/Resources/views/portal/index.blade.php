@php
    $checked = session('checked', []);
    $formatUptime = function (?int $seconds): ?string {
        if ($seconds === null) {
            return null;
        }
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return ($days > 0 ? "{$days} hari " : '').sprintf('%d jam %d menit', $hours, $minutes);
    };
@endphp
<x-layouts.portal title="Perangkat" heading="Perangkat saya" :back="route('portal.account')" back-label="Kembali ke akun" nav="account">
    @forelse ($onts as $ont)
        @php
            $live = $checked[$ont->id] ?? null;
            $online = $live['online'] ?? $ont->online;
            $lastInform = isset($live['lastInformAt']) ? \Carbon\CarbonImmutable::parse($live['lastInformAt']) : ($ont->lastInformAt ? \Carbon\CarbonImmutable::instance($ont->lastInformAt) : null);
        @endphp
        <section class="isp-card isp-portal-ont" aria-labelledby="ont-{{ $ont->id }}">
            <div class="isp-head-row">
                <h2 class="isp-card__title" id="ont-{{ $ont->id }}">{{ trim(($ont->vendor ?? '').' '.($ont->productClass ?? '')) ?: 'ONT' }}</h2>
                <span @class(['isp-badge', 'isp-badge--success' => $online, 'isp-badge--danger' => ! $online])><span class="isp-badge__dot"></span>{{ $online ? 'Online' : 'Offline' }}</span>
            </div>
            <p class="isp-card__meta">Modem fiber (ONT) di lokasi Anda</p>

            <dl class="isp-portal-list">
                <div><dt>Nomor seri</dt><dd class="isp-num">{{ $ont->serialNumber }}</dd></div>
                @if ($ont->macAddress)
                    <div><dt>MAC</dt><dd class="isp-num">{{ strtoupper($ont->macAddress) }}</dd></div>
                @endif
                <div><dt>Terakhir terhubung</dt><dd>{{ $lastInform ? $lastInform->locale('id')->diffForHumans() : 'Belum pernah' }}</dd></div>
                @if ($live && $formatUptime($live['uptime'] ?? null))
                    <div><dt>Menyala selama</dt><dd>{{ $formatUptime($live['uptime']) }}</dd></div>
                @endif
                @if ($live && filled($live['ssid'] ?? null))
                    <div><dt>Nama Wi-Fi</dt><dd>{{ $live['ssid'] }}</dd></div>
                @endif
            </dl>
            <p class="isp-help">{{ $live ? 'Dibaca langsung dari perangkat barusan.' : 'Dari pembaruan terakhir. Tekan Cek status untuk membaca langsung.' }}</p>

            <div class="isp-actions">
                <form method="POST" action="{{ route('portal.devices.status', $ont->id) }}" data-isp-busy-form>
                    @csrf
                    <button class="isp-btn isp-btn--outline" type="submit" data-busy-label="Membaca…"><x-isp.icon name="sync" />Cek status</button>
                </form>
                <button class="isp-btn isp-btn--outline isp-btn--grow" type="button" data-isp-dialog-open="restart-{{ $ont->id }}"><x-isp.icon name="restart_alt" />Restart</button>
            </div>

            <dialog class="isp-dialog" id="restart-{{ $ont->id }}" aria-labelledby="restart-{{ $ont->id }}-title">
                <form method="POST" action="{{ route('portal.devices.reboot', $ont->id) }}" data-isp-busy-form>
                    @csrf
                    <h2 id="restart-{{ $ont->id }}-title">Restart perangkat?</h2>
                    <p>Internet di rumah terputus sekitar 1 sampai 3 menit selama perangkat menyala ulang. Batas {{ \App\Modules\Device\Http\Controllers\Portal\DeviceController::REBOOT_LIMIT }} kali per 30 menit.</p>
                    <div class="isp-actions">
                        <button class="isp-btn isp-btn--outline" type="button" data-isp-dialog-close>Batal</button>
                        <button class="isp-btn isp-btn--danger isp-btn--grow" type="submit" data-busy-label="Mengirim…">Ya, restart</button>
                    </div>
                </form>
            </dialog>

            <details class="isp-portal-disclosure" @if ($errors->hasAny(['ssid', 'password'])) open @endif>
                <summary><x-isp.icon name="wifi_password" />Ubah nama dan kata sandi Wi-Fi</summary>
                <form method="POST" action="{{ route('portal.devices.wifi', $ont->id) }}" data-isp-busy-form novalidate>
                    @csrf
                    @method('PUT')
                    <div class="isp-field-group">
                        <label class="isp-label" for="ssid-{{ $ont->id }}">Nama Wi-Fi (SSID)</label>
                        <input class="form-control isp-input @error('ssid') is-invalid @enderror" id="ssid-{{ $ont->id }}" name="ssid" maxlength="32" value="{{ old('ssid', $live['ssid'] ?? '') }}" required autocomplete="off"
                            @error('ssid') aria-describedby="ssid-{{ $ont->id }}-error" aria-invalid="true" @enderror>
                        @error('ssid')
                            <p class="isp-error" id="ssid-{{ $ont->id }}-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="isp-field-group">
                        <label class="isp-label" for="wifi-password-{{ $ont->id }}">Kata sandi Wi-Fi baru</label>
                        <input class="form-control isp-input @error('password') is-invalid @enderror" type="password" id="wifi-password-{{ $ont->id }}" name="password" minlength="8" maxlength="63" required autocomplete="new-password"
                            aria-describedby="wifi-password-{{ $ont->id }}-help @error('password') wifi-password-{{ $ont->id }}-error @enderror" @error('password') aria-invalid="true" @enderror>
                        <p class="isp-help" id="wifi-password-{{ $ont->id }}-help">8 sampai 63 karakter.</p>
                        @error('password')
                            <p class="isp-error" id="wifi-password-{{ $ont->id }}-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="isp-field-group">
                        <label class="isp-label" for="wifi-password-confirm-{{ $ont->id }}">Ulangi kata sandi Wi-Fi</label>
                        <input class="form-control isp-input" type="password" id="wifi-password-confirm-{{ $ont->id }}" name="password_confirmation" required autocomplete="new-password">
                    </div>
                    <p class="isp-note">Semua ponsel dan laptop terputus dari Wi-Fi dan perlu disambungkan ulang dengan kata sandi baru.</p>
                    <div class="isp-actions">
                        <button class="isp-btn isp-btn--primary isp-btn--grow" type="submit" data-busy-label="Mengirim…">Simpan Wi-Fi</button>
                    </div>
                </form>
            </details>
        </section>
    @empty
        <div class="isp-empty">
            <x-isp.icon name="router" />
            <h2>Belum ada perangkat</h2>
            <p>Perangkat di lokasi Anda belum terdaftar di sistem. Hubungi ISP Anda bila internet sudah terpasang.</p>
        </div>
    @endforelse
</x-layouts.portal>
