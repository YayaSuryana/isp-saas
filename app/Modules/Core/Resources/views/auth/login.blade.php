<x-layouts.guest title="Masuk">
    <div class="isp-auth__card">
        <div class="isp-auth__brand">
            <span class="isp-sidebar__mark"><x-isp.icon name="lan" /></span>
            <span class="isp-sidebar__name">ISP Core</span>
        </div>

        <h1 class="isp-auth__title">Masuk</h1>
        <p class="isp-auth__lead">Staf masuk dengan email. Pelanggan boleh memakai email atau ID pelanggan (CUST-…).</p>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger isp-auth__alert" role="alert" id="login-errors">
                <x-isp.icon name="warning" />
                <span>
                    @foreach ($errors->all() as $message)
                        <span class="d-block">{{ $message }}</span>
                    @endforeach
                </span>
            </div>
        @endif

        {{-- After a failed attempt the identifier is kept, so the password is what needs typing again. --}}
        @php($focusPassword = $errors->any() && filled(old('email')))

        <form method="POST" action="{{ route('login.store') }}" novalidate data-isp-busy-form>
            @csrf

            <div class="form-group">
                <label for="email">Email atau ID pelanggan</label>
                <input type="text" id="email" name="email" value="{{ old('email') }}" inputmode="email" autocapitalize="none" spellcheck="false"
                    @class(['form-control', 'is-invalid' => $errors->has('email')])
                    autocomplete="username" enterkeyhint="next" required
                    @unless ($focusPassword) autofocus @endunless
                    @error('email') aria-describedby="login-errors" aria-invalid="true" @enderror>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="isp-password">
                    <input type="password" id="password" name="password"
                        @class(['form-control', 'is-invalid' => $errors->has('password')])
                        autocomplete="current-password" enterkeyhint="go" required
                        @if ($focusPassword) autofocus aria-describedby="login-errors" @endif
                        @error('password') aria-invalid="true" @enderror>
                    <button type="button" class="isp-password__toggle" data-isp-password-toggle="password" aria-pressed="false" aria-label="Tampilkan password" hidden>
                        <x-isp.icon name="visibility" class="isp-password__show" />
                        <x-isp.icon name="visibility_off" class="isp-password__hide" />
                    </button>
                </div>
            </div>

            <div class="form-group custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="remember" name="remember" value="1" @checked(old('remember'))>
                <label class="custom-control-label" for="remember">Ingat saya</label>
            </div>

            <button type="submit" class="btn btn-primary btn-block mt-4" data-busy-label="Memproses…">Masuk</button>
        </form>

        <div class="isp-auth__links">
            <a href="{{ route('portal.password.request') }}">Pelanggan: lupa atau belum punya kata sandi?</a>
            <a href="{{ route('teknisi.login') }}" class="isp-auth__link-mobile">Teknisi: masuk di halaman teknisi</a>
        </div>
    </div>
</x-layouts.guest>
