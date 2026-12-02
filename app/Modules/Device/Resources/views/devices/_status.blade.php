{{-- ONT state badge: online when the last inform is inside the ACS-D window. --}}
@if ($online)
    <x-isp.badge status="success" :dot="true">Online</x-isp.badge>
@else
    <x-isp.badge status="danger" :dot="true">Offline</x-isp.badge>
@endif
