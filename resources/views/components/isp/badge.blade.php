{{-- status: success, danger, warning, info, method, or null for neutral. --}}
@props(['status' => null, 'dot' => false])
<span {{ $attributes->class(['isp-badge', 'isp-badge--'.$status => $status !== null]) }}>
    @if ($dot)
        <span class="isp-badge__dot" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
