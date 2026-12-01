{{--
    Stat card. value = null shows the empty text instead of a number, so a
    card never displays a figure that is not in the database.
--}}
@props([
    'label',
    'value' => null,
    'icon' => null,
    'hint' => null,
    'alert' => false,
    'badge' => null,
    'emptyText' => 'Belum ada data',
])
<section {{ $attributes->class(['isp-stat-card', 'isp-stat-card--alert' => $alert]) }}>
    <div class="isp-stat-card__head">
        <h2 class="isp-stat-card__label h6">{{ $label }}</h2>
        @if ($badge)
            <x-isp.badge status="danger">{{ $badge }}</x-isp.badge>
        @elseif ($icon)
            <span class="isp-stat-card__icon"><x-isp.icon :name="$icon" /></span>
        @endif
    </div>
    @if ($value === null)
        <p class="isp-stat-card__empty">{{ $emptyText }}</p>
    @else
        <p class="isp-stat-card__value">{{ $value }}</p>
    @endif
    @if ($hint)
        <p class="isp-stat-card__hint">{{ $hint }}</p>
    @endif
</section>
