<x-layouts.portal title="Akun" heading="Akun saya" nav="account">
    <section class="isp-card" aria-labelledby="profil">
        <h2 class="isp-card__title" id="profil">{{ $profile['name'] }}</h2>
        <p class="isp-card__meta isp-num">ID pelanggan {{ $profile['code'] }}</p>
        <dl class="isp-portal-list">
            <div><dt>Email</dt><dd>{{ $profile['email'] ?: 'Belum ada' }}</dd></div>
            <div><dt>WhatsApp</dt><dd class="isp-num">{{ $profile['phone'] ?: 'Belum ada' }}</dd></div>
            <div><dt>Alamat pemasangan</dt><dd>{{ $profile['address'] ?: 'Belum ada' }}</dd></div>
        </dl>
        <p class="isp-note">Data ini dikelola ISP Anda. Untuk mengubahnya, buat tiket di menu Bantuan.</p>
    </section>

    <a class="isp-card isp-portal-link" href="{{ route('portal.devices.index') }}">
        <x-isp.icon name="router" />
        <span><strong>Perangkat (ONT)</strong><small>Ubah nama dan kata sandi Wi-Fi, restart router</small></span>
        <x-isp.icon name="chevron_right" />
    </a>

    <section class="isp-card" aria-labelledby="ganti-sandi">
        <h2 class="isp-card__title" id="ganti-sandi">Kata sandi portal</h2>
        <form method="POST" action="{{ route('portal.account.password') }}" data-isp-busy-form novalidate>
            @csrf
            @method('PUT')
            @foreach (['current_password' => ['Kata sandi saat ini', 'current-password'], 'password' => ['Kata sandi baru', 'new-password'], 'password_confirmation' => ['Ulangi kata sandi baru', 'new-password']] as $field => [$label, $autocomplete])
                <div class="isp-field-group">
                    <label class="isp-label" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control isp-input @error($field) is-invalid @enderror" type="password" id="{{ $field }}" name="{{ $field }}" autocomplete="{{ $autocomplete }}" required
                        @error($field) aria-describedby="{{ $field }}-error" aria-invalid="true" @enderror>
                    @error($field)
                        <p class="isp-error" id="{{ $field }}-error">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
            <div class="isp-actions">
                <button class="isp-btn isp-btn--primary isp-btn--grow" type="submit" data-busy-label="Menyimpan…">Simpan kata sandi</button>
            </div>
        </form>
    </section>

    <form method="POST" action="{{ route('portal.logout') }}">
        @csrf
        <button class="isp-btn isp-btn--outline isp-btn--block isp-portal-logout" type="submit"><x-isp.icon name="logout" />Keluar</button>
    </form>
</x-layouts.portal>
