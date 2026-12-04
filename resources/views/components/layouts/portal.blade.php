@props([
    'title',
    'heading',
    'subheading' => null,
    'back' => null,
    'backLabel' => 'Kembali',
    'nav' => 'home',
])
{{--
    Customer portal (decision PRT-A): one column from 360 px with a bottom
    navigation, like the technician screens. Own bundle (portal.css/js).
--}}
@php
    $portalProfile = app(\App\Modules\Customer\Services\PortalCustomer::class)->profile();
    $portalInitials = \Illuminate\Support\Str::of($portalProfile['name'])->explode(' ')->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $portalNav = [
        'home' => ['label' => 'Beranda', 'icon' => 'home', 'route' => 'portal.home'],
        'billing' => ['label' => 'Tagihan', 'icon' => 'receipt_long', 'route' => 'portal.invoices.index'],
        'help' => ['label' => 'Bantuan', 'icon' => 'support', 'route' => 'portal.tickets.index'],
        'account' => ['label' => 'Akun', 'icon' => 'person', 'route' => 'portal.account'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FF7214">
    <title>{{ $title }} · Portal Pelanggan</title>
    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
</head>
<body class="isp-body">
<a class="isp-skip" href="#isi">Lewati ke isi</a>
<div class="isp-field isp-portal">
    <header class="isp-appbar">
        @if ($back)
            <a class="isp-icon-btn" href="{{ $back }}" aria-label="{{ $backLabel }}"><x-isp.icon name="arrow_back" /></a>
        @else
            <span class="isp-avatar" aria-hidden="true">{{ $portalInitials }}</span>
        @endif
        <div class="isp-appbar__title">
            <h1>{{ $heading }}</h1>
            <p>{{ $subheading ?? 'ID '.$portalProfile['code'] }}</p>
        </div>
    </header>

    <main class="isp-field__main" id="isi" tabindex="-1">
        @if (session('status'))
            <div class="isp-alert isp-alert--success" role="status">
                <x-isp.icon name="check_circle" />
                <span>{{ session('status') }}</span>
            </div>
        @endif
        @if ($errors->any())
            <div class="isp-alert isp-alert--danger" role="alert">
                <x-isp.icon name="warning" />
                <span>{{ $errors->has('portal') ? $errors->first('portal') : 'Belum tersimpan. Periksa isian yang ditandai.' }}</span>
            </div>
        @endif

        {{ $slot }}
    </main>

    <nav class="isp-bottom-nav" aria-label="Navigasi portal">
        @foreach ($portalNav as $key => $item)
            <a class="isp-bottom-nav__link" href="{{ route($item['route']) }}" @if ($nav === $key) aria-current="page" @endif><x-isp.icon :name="$item['icon']" />{{ $item['label'] }}</a>
        @endforeach
    </nav>
</div>
</body>
</html>
