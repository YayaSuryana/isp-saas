<x-layouts.guest title="Kata sandi baru">
    <div class="isp-auth__card">
        <div class="isp-auth__brand">
            <span class="isp-sidebar__mark"><x-isp.icon name="lan" /></span>
            <span class="isp-sidebar__name">Portal Pelanggan</span>
        </div>

        @if ($valid)
            <h1 class="isp-auth__title">Kata sandi baru</h1>
            <p class="isp-auth__lead">Minimal 8 karakter. Setelah tersimpan, masuk dengan email atau ID pelanggan dan kata sandi ini.</p>

            <form method="POST" action="{{ route('portal.password.reset.update', [$account, $token]) }}" novalidate>
                @csrf

                <div class="form-group">
                    <label for="password">Kata sandi baru</label>
                    <input type="password" id="password" name="password" minlength="8"
                        @class(['form-control', 'is-invalid' => $errors->has('password')])
                        autocomplete="new-password" required autofocus
                        @error('password') aria-describedby="password-error" aria-invalid="true" @enderror>
                    @error('password')
                        <div class="invalid-feedback" id="password-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Ulangi kata sandi baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block mt-4">Simpan kata sandi</button>
            </form>
        @else
            <h1 class="isp-auth__title">Tautan tidak berlaku</h1>
            <p class="isp-auth__lead">Tautan ini sudah dipakai atau lewat 60 menit. Minta tautan baru untuk mengatur kata sandi.</p>
            <a class="btn btn-primary btn-block" href="{{ route('portal.password.request') }}">Minta tautan baru</a>
        @endif

        <p class="isp-auth__aside"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </div>
</x-layouts.guest>
