{{-- Placeholder page for a menu whose module has not been built yet. --}}
@props(['title', 'module', 'icon' => 'construction'])
<x-layouts.admin :title="$title">
    <x-isp.page-header :title="$title" />
    <div class="isp-panel">
        <x-isp.empty-state title="Halaman ini belum tersedia" :icon="$icon">
            Isinya dibangun di sesi modul {{ $module }}.
        </x-isp.empty-state>
    </div>
</x-layouts.admin>
