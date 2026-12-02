{{-- Router connection state badge. A router that was never tested shows "Belum dites" whatever its stored status. --}}
@php
    [$tone, $label] = $tested ?? true ? match ($status) {
        'online' => ['success', 'Terhubung'],
        'offline' => ['danger', 'Tidak terjangkau'],
        default => [null, 'Belum dites'],
    } : [null, 'Belum dites'];
@endphp
<x-isp.badge :status="$tone" :dot="true">{{ $label }}</x-isp.badge>
