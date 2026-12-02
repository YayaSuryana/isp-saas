{{-- Row action as a small icon link. The label is the tooltip and the screen-reader text. --}}
@props(['href', 'icon', 'label'])
<a href="{{ $href }}" {{ $attributes->class(['isp-icon-btn']) }} title="{{ $label }}">
    <x-isp.icon :name="$icon" />
    <span class="sr-only">{{ $label }}</span>
</a>
