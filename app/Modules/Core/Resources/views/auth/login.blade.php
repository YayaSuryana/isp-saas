<x-layouts.guest title="Masuk">
    <div class="isp-auth__card">
        <header class="isp-auth__intro" aria-labelledby="login-title">
            <div class="isp-auth__brand">
                <span class="isp-sidebar__mark"><x-isp.icon name="lan" /></span>
                <span class="isp-sidebar__name">ISP Core</span>
            </div>

            <h1 class="isp-auth__title" id="login-title">Masuk</h1>
            <p class="isp-auth__lead">Staf masuk dengan email. Pelanggan boleh memakai email atau ID pelanggan (CUST-…).</p>
        </header>

        <div class="isp-auth__form">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" aria-labelledby="login-title" novalidate>
                @csrf

                <div class="form-group">
                    <label for="email">Email atau ID pelanggan</label>
                    <input type="text" id="email" name="email" value="{{ old('email') }}" inputmode="email" autocapitalize="none" spellcheck="false"
                        @class(['form-control', 'is-invalid' => $errors->has('email')])
                        autocomplete="username" required autofocus
                        @error('email') aria-describedby="email-error" aria-invalid="true" @enderror>
                    @error('email')
                        <div class="invalid-feedback" id="email-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                        @class(['form-control', 'is-invalid' => $errors->has('password')])
                        autocomplete="current-password" required
                        @error('password') aria-describedby="password-error" aria-invalid="true" @enderror>
                    @error('password')
                        <div class="invalid-feedback" id="password-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="remember" name="remember" value="1" @checked(old('remember'))>
                    <label class="custom-control-label" for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-primary btn-block mt-4">Masuk</button>
            </form>

            <footer class="isp-auth__aside">
                <nav aria-label="Bantuan akun">
                    <a href="{{ route('portal.password.request') }}">Pelanggan: lupa atau belum punya kata sandi?</a>
                </nav>
            </footer>
        </div>
    </div>
</x-layouts.guest>
