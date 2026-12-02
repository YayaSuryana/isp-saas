@php
    $local = fn ($at) => $at?->copy()->setTimezone($timezone)->locale('id');
@endphp
<x-layouts.admin title="GAMAS">
    <x-isp.page-header title="Tiket & Gangguan" description="Gangguan massal per area dan pemberitahuan WhatsApp bertahap ke pelanggan terdampak.">
        @can('helpdesk.gamas.broadcast')
            <x-slot:actions>
                <a href="{{ route('tickets.gamas.create') }}" class="btn btn-primary"><x-isp.icon name="campaign" />Tetapkan GAMAS</a>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    <x-isp.helpdesk-tabs active="gamas" />
    <x-isp.flash />

    <x-isp.table class="isp-table-stack" title="Gangguan massal" :description="$items->total().' GAMAS'" :paginator="$items"
        empty-title="Belum ada GAMAS" empty-text="Tetapkan GAMAS saat NOC memastikan gangguan mengenai satu area.">
        <x-slot:head>
            <th scope="col">Gangguan</th>
            <th scope="col">Waktu</th>
            <th scope="col">Pemberitahuan</th>
            <th scope="col">Status</th>
        </x-slot:head>
        @foreach ($items as $item)
            @php($broadcast = $latest[$item->id] ?? null)
            @php($itemProgress = $progress[$item->id] ?? null)
            <tr>
                <td>
                    <a href="{{ route('tickets.gamas.show', $item) }}" class="isp-table__name">{{ $item->title }}</a>
                    <span class="isp-table__sub">{{ $areas[$item->area_id] ?? '–' }}</span>
                </td>
                <td class="isp-num text-nowrap" data-label="Mulai">
                    {{ $local($item->start_time)->translatedFormat('j M H:i') }}
                    <span class="isp-table__sub">
                        @if ($item->resolved_at)
                            Pulih {{ $local($item->resolved_at)->translatedFormat('j M H:i') }}
                        @elseif ($item->estimated_resolve_time)
                            Est. pulih {{ $local($item->estimated_resolve_time)->translatedFormat('j M H:i') }}
                        @endif
                    </span>
                </td>
                <td class="isp-num" data-label="Pemberitahuan">
                    @if ($broadcast)
                        {{ $broadcast->kind->label() }} · {{ $broadcast->status->label() }}
                        <span class="isp-table__sub">{{ $itemProgress['counts']['sent'] }} dari {{ $itemProgress['total'] }} terkirim</span>
                    @else
                        <span class="text-muted">Tidak dikirim</span>
                    @endif
                </td>
                <td>
                    @if ($item->status === 'active')
                        <x-isp.badge status="danger" :dot="true">Berlangsung</x-isp.badge>
                    @else
                        <x-isp.badge status="success" :dot="true">Pulih</x-isp.badge>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
