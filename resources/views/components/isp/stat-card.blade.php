{{--
    Stat card. value = null shows the empty text instead of a number, so a
    card never displays a figure that is not in the database.
    tone: primary, success, warning, danger, info (colour of the icon tile).
--}}
@props([
    'label',
    'value' => null,
    'icon' => null,
    'tone' => 'primary',
    'hint' => null,
    'alert' => false,
    'badge' => null,
    'emptyText' => 'Belum ada data',
])
<section {{ $attributes->class(['isp-stat-card', 'isp-stat-card--alert' => $alert]) }}>
    <div class="isp-stat-card__head">
        @if ($icon)
            <span @class(['isp-tile', 'isp-tile--'.($alert ? 'danger' : $tone) => ($alert || $tone !== 'primary')])><x-isp.icon :name="$icon" /></span>
        @endif
        <h2 class="isp-stat-card__label h6">{{ $label }}</h2>
        @if ($badge)
            <x-isp.badge status="danger">{{ $badge }}</x-isp.badge>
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
