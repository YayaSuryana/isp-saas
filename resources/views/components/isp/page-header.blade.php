@props(['title', 'description' => null])
<div class="isp-page-header">
    <div>
        <h1 class="isp-page-header__title">{{ $title }}</h1>
        @if ($description)
            <p class="isp-page-header__description">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="isp-page-header__actions">{{ $actions }}</div>
    @endisset
</div>
