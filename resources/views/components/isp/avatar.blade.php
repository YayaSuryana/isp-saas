{{-- Initials avatar (no photos, decision UI-L). size: md (44 px) or sm (36 px). --}}
@props(['name', 'size' => 'md'])
@php
    $initials = collect(preg_split('/\s+/', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp
<span {{ $attributes->class(['isp-avatar', 'isp-avatar--sm' => $size === 'sm']) }} aria-hidden="true">{{ $initials }}</span>
