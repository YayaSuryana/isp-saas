@props(['title' => null])
@use('App\Modules\Core\Rbac\SystemRole')
@php
    $user = auth()->user();
    $fieldOnly = app(\App\Modules\Core\Services\UserDirectory::class)->isTechnician($user);
    $visible = fn (array $item): bool => ($item['permissions'] === [] || $user->canAny($item['permissions']))
        && (! $fieldOnly || in_array($item['active'], config('admin-menu.technician_routes'), true));
    $mainMenu = array_filter(config('admin-menu.main'), $visible);
    $bottomMenu = array_filter(config('admin-menu.bottom'), $visible);
    $roleLabel = $user->roles
        ->map(fn ($role) => SystemRole::tryFrom($role->name)?->label() ?? $role->name)
        ->implode(', ');
@endphp
<x-layouts.base :title="$title" body-class="isp-app">
    <a href="#isp-main" class="sr-only sr-only-focusable isp-skip-link">Lewati ke konten</a>

    <aside class="isp-sidebar" id="isp-sidebar" aria-label="Navigasi">
        <a href="{{ route($fieldOnly ? 'teknisi.index' : 'dashboard') }}" class="isp-sidebar__brand">
            <span class="isp-sidebar__mark"><x-isp.icon name="lan" /></span>
            <span>
                <span class="isp-sidebar__name">ISP Core</span>
                @if ($user->tenant)
                    <span class="isp-sidebar__tenant" title="{{ $user->tenant->name }}">{{ $user->tenant->name }}</span>
                @endif
            </span>
        </a>

        <div class="isp-sidebar__body">
            <nav aria-labelledby="isp-menu-heading">
                <h2 class="isp-sidebar__heading" id="isp-menu-heading">Menu Utama</h2>
                <ul class="isp-nav">
                    @foreach ($mainMenu as $item)
                        <x-isp.nav-item :item="$item" />
                    @endforeach
                </ul>
            </nav>
        </div>

        <nav class="isp-nav--bottom" aria-label="Bantuan dan status">
            <ul class="isp-nav">
                @foreach ($bottomMenu as $item)
                    <x-isp.nav-item :item="$item" />
                @endforeach
            </ul>
        </nav>
    </aside>
    <div class="isp-backdrop" data-isp-sidebar-close></div>

    <div class="isp-main">
        <header class="isp-topbar">
            <button type="button" class="isp-topbar__toggle" data-isp-sidebar-toggle aria-controls="isp-sidebar" aria-expanded="false">
                <x-isp.icon name="menu" />
                <span class="sr-only">Buka menu</span>
            </button>

            @unless ($fieldOnly)
            <form class="isp-search" role="search" action="{{ route('search') }}" method="GET">
                <label for="isp-search-input" class="sr-only">Cari</label>
                <x-isp.icon name="search" />
                <input type="search" id="isp-search-input" name="q" class="form-control" placeholder="Cari invoice, pelanggan, ASN…" value="{{ request()->routeIs('search') ? request('q') : '' }}">
            </form>
            @endunless

            <div class="dropdown ml-auto">
                <button type="button" class="isp-profile" id="isp-profile-menu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="isp-profile__text">
                        <span class="isp-profile__name">{{ $user->name }}</span>
                        @if ($roleLabel !== '')
                            <span class="isp-profile__role">{{ $roleLabel }}</span>
                        @endif
                    </span>
                    <x-isp.avatar :name="$user->name" />
                    <x-isp.icon name="keyboard_arrow_down" class="text-muted" />
                </button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="isp-profile-menu">
                    <span class="dropdown-item-text text-muted">{{ $user->email }}</span>
                    <div class="dropdown-divider"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">
                            <x-isp.icon name="logout" class="mr-2" />
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main id="isp-main" class="isp-content" tabindex="-1">
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
