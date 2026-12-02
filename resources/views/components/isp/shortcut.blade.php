{{--
    Card that links to a screen, with a figure from the database.
    tone: primary, success, warning, danger, info.
--}}
@props(['href', 'label', 'value', 'icon', 'tone' => 'primary'])
<a href="{{ $href }}" {{ $attributes->class(['isp-shortcut']) }}>
    <span @class(['isp-tile', 'isp-tile--round', 'isp-tile--'.$tone => $tone !== 'primary'])><x-isp.icon :name="$icon" /></span>
    <span class="isp-shortcut__text">
        <span class="isp-shortcut__label">{{ $label }}</span>
        <span class="isp-shortcut__value">{{ $value }}</span>
    </span>
    <x-isp.icon name="chevron_right" class="isp-shortcut__chevron" />
</a>
