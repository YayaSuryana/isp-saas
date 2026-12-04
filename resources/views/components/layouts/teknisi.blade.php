@props([
    'title',
    'heading',
    'subheading' => null,
    'back' => null,
    'backLabel' => 'Kembali',
    'nav' => 'tickets',
    'form' => false,
])
{{--
    Technician layout (S4.7): one column from 360 px, bottom navigation,
    no admin sidebar. Own bundle (teknisi.css/js) and the PWA manifest.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FF7214">
    <title>{{ $title }} · ISP Core</title>
    <link rel="manifest" href="{{ asset('teknisi.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/teknisi-192.png') }}" sizes="192x192" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('icons/teknisi-apple-touch.png') }}">
    @vite(['resources/css/teknisi.css', 'resources/js/teknisi.js'])
</head>
<body class="isp-body">
<div @class(['isp-field', 'isp-field--form' => $form])>
    <header class="isp-appbar">
        @if ($back)
            <a class="isp-icon-btn" href="{{ $back }}" aria-label="{{ $backLabel }}"><x-isp.icon name="arrow_back" /></a>
        @else
            <span class="isp-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}</span>
        @endif
        <div class="isp-appbar__title">
            <h1>{{ $heading }}</h1>
            @if ($subheading)
                <p>{{ $subheading }}</p>
            @endif
        </div>
        @unless ($back)
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="isp-icon-btn" type="submit" aria-label="Keluar"><x-isp.icon name="logout" /></button>
            </form>
        @endunless
    </header>

    <main class="isp-field__main" id="isi">
        @if (session('status'))
            <div class="isp-alert isp-alert--success" role="status">
                <x-isp.icon name="check_circle" />
                <span>{{ session('status') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div class="isp-alert isp-alert--danger" role="alert">
                <x-isp.icon name="warning" />
                <span>{{ $errors->has('ont') ? $errors->first('ont') : 'Belum tersimpan. Periksa isian yang ditandai.' }}</span>
            </div>
        @endif

        {{ $slot }}
    </main>

    {{ $footer ?? '' }}

    @if ($nav)
        <nav class="isp-bottom-nav" aria-label="Navigasi teknisi">
            <a class="isp-bottom-nav__link" href="{{ route('teknisi.index') }}" @if ($nav === 'tickets') aria-current="page" @endif><x-isp.icon name="confirmation_number" />Tiket</a>
            <a class="isp-bottom-nav__link" href="{{ route('teknisi.gamas') }}" @if ($nav === 'gamas') aria-current="page" @endif><x-isp.icon name="campaign" />GAMAS</a>
        </nav>
    @endif
</div>
</body>
</html>
