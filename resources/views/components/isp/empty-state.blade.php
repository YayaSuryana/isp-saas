@props(['title', 'icon' => 'inbox'])
<div {{ $attributes->class(['isp-empty']) }}>
    <span class="isp-tile isp-tile--round"><x-isp.icon :name="$icon" /></span>
    <p class="isp-empty__title">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <p class="isp-empty__text">{{ $slot }}</p>
    @endif
</div>
