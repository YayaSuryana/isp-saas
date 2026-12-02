@use('App\Modules\Core\Models\Tenant')
@php
    $links = [
        ['label' => 'Ringkasan', 'route' => 'settings.index', 'active' => 'settings.index'],
        ['label' => 'Cabang', 'route' => 'settings.branches.index', 'active' => 'settings.branches.*'],
        ['label' => 'Area', 'route' => 'settings.areas.index', 'active' => 'settings.areas.*'],
        ['label' => 'Pengguna', 'route' => 'settings.users.index', 'active' => 'settings.users.*'],
        ['label' => 'Parameter', 'route' => 'settings.values.index', 'active' => 'settings.values.*'],
    ];

    if (auth()->user()->can('viewAny', Tenant::class)) {
        $links[] = ['label' => 'Tenant', 'route' => 'settings.tenants.index', 'active' => 'settings.tenants.*'];
    }
@endphp
<nav aria-label="Bagian Settings">
    <ul class="isp-subnav">
        @foreach ($links as $link)
            @php($isActive = request()->routeIs($link['active']))
            <li>
                <a href="{{ route($link['route']) }}" @class(['isp-subnav__link', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>{{ $link['label'] }}</a>
            </li>
        @endforeach
    </ul>
</nav>
<x-isp.flash />
