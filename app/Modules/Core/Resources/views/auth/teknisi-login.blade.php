{{--
    Technician login (S4.7, docs/ui/mockup/teknisi-login.html). Posts to the
    same login as the admin panel; a technician lands on the taskboard.
    "Lupa kata sandi" waits for a password reset flow (not decided yet).
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#FF7214">
    <title>Masuk Teknisi · ISP Core</title>
    <link rel="manifest" href="{{ asset('teknisi.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/teknisi-192.png') }}" sizes="192x192" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('icons/teknisi-apple-touch.png') }}">
    @vite(['resources/css/teknisi.css', 'resources/js/teknisi.js'])
</head>
<body class="isp-body">
<main class="isp-login">
    <div class="isp-login__panel">
        <div class="isp-login__brand">
            <span class="isp-login__mark"><x-isp.icon name="lan" /></span>
            <span class="isp-login__name">ISP Core</span>
        </div>

        <h1 class="isp-login__title">Masuk sebagai Teknisi</h1>

        @if ($errors->any())
            <div class="isp-alert isp-alert--danger" role="alert">
                <x-isp.icon name="warning" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" novalidate data-isp-busy-form>
            @csrf
            <div class="isp-field-group">
                <label class="isp-label" for="email">Email</label>
                <input @class(['form-control', 'isp-input', 'is-invalid' => $errors->has('email')]) type="email" id="email" name="email" value="{{ old('email') }}"
                    autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" enterkeyhint="next" required
                    @unless ($errors->any()) autofocus @endunless @error('email') aria-invalid="true" @enderror>
            </div>

            <div class="isp-field-group">
                <label class="isp-label" for="password">Kata sandi</label>
                <input @class(['form-control', 'isp-input', 'is-invalid' => $errors->has('password')]) type="password" id="password" name="password"
                    autocomplete="current-password" enterkeyhint="go" required
                    @if ($errors->any()) autofocus @endif @error('password') aria-invalid="true" @enderror>
            </div>

            <button class="isp-btn isp-btn--primary isp-login__submit" type="submit" data-busy-label="Memproses…">Masuk</button>
        </form>
    </div>
</main>
</body>
</html>
