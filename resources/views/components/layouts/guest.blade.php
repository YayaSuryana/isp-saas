@props(['title' => null])
<x-layouts.base :title="$title">
    <main class="isp-auth">
        {{ $slot }}
    </main>
</x-layouts.base>
