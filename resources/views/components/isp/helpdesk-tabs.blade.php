{{-- Tickets menu tabs: tickets and mass outages (GAMAS). --}}
@props(['active'])
<x-isp.subnav label="Halaman Tickets" :items="[
    ['label' => 'Tiket', 'icon' => 'confirmation_number', 'href' => route('tickets.index'), 'active' => $active === 'tickets'],
    ['label' => 'GAMAS', 'icon' => 'campaign', 'href' => route('tickets.gamas.index'), 'active' => $active === 'gamas'],
]" />
