<x-layouts.guest title="Atur kata sandi portal">
    <div class="isp-auth__card">
        <div class="isp-auth__brand">
            <span class="isp-sidebar__mark"><x-isp.icon name="lan" /></span>
            <span class="isp-sidebar__name">Portal Pelanggan</span>
        </div>

        <h1 class="isp-auth__title">Atur kata sandi</h1>
        <p class="isp-auth__lead">Untuk pelanggan yang lupa kata sandi atau baru pertama kali masuk. Kami kirim tautan ke email yang terdaftar, atau ke WhatsApp bila email belum ada.</p>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('portal.password.email') }}" novalidate>
            @csrf

            <div class="form-group">
                <label for="identifier">Email atau ID pelanggan</label>
                <input type="text" id="identifier" name="identifier" value="{{ old('identifier') }}" inputmode="email" autocapitalize="none" spellcheck="false"
                    @class(['form-control', 'is-invalid' => $errors->has('identifier')])
                    autocomplete="username" required autofocus
                    @error('identifier') aria-describedby="identifier-error" aria-invalid="true" @enderror>
                @error('identifier')
                    <div class="invalid-feedback" id="identifier-error">{{ $message }}</div>
                @enderror
                <small class="form-text text-muted">ID pelanggan ada di tagihan Anda, contoh CUST-00012.</small>
            </div>

            <button type="submit" class="btn btn-primary btn-block mt-4">Kirim tautan</button>
        </form>

        <p class="isp-auth__aside"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </div>
</x-layouts.guest>
