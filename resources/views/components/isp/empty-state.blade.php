@props(['title', 'icon' => 'inbox'])
<div {{ $attributes->class(['isp-empty']) }}>
    <x-isp.icon :name="$icon" />
    <p class="isp-empty__title">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <p class="isp-empty__text">{{ $slot }}</p>
    @endif
</div>
