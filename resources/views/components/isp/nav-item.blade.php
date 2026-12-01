@props(['item'])
@php($isActive = request()->routeIs($item['active']))
<li>
    <a href="{{ route($item['route']) }}" @class(['isp-nav__link', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>
        <x-isp.icon :name="$item['icon']" />
        <span>{{ $item['label'] }}</span>
    </a>
</li>
