@php
    $portalStatus = match ($ticket->status) {
        'resolved' => ['Selesai', 'success'],
        'in_progress' => ['Sedang ditangani', 'info'],
        default => ['Menunggu ditangani', 'warning'],
    };
@endphp
<span class="isp-badge isp-badge--{{ $portalStatus[1] }}"><span class="isp-badge__dot"></span>{{ $portalStatus[0] }}</span>
