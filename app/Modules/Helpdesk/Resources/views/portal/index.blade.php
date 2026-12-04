@php
    $tz = config('app.timezone');
@endphp
<x-layouts.portal title="Bantuan" heading="Bantuan & tiket" nav="help">
    <div class="isp-stats">
        <div class="isp-card">
            <p class="isp-stat__label">Tiket aktif</p>
            <p class="isp-stat__value">{{ $active->count() }}</p>
        </div>
        <div class="isp-card">
            <p class="isp-stat__label">Tiket selesai</p>
            <p class="isp-stat__value">{{ $resolved->count() }}</p>
        </div>
    </div>

    <a class="isp-btn isp-btn--primary isp-btn--block" href="{{ route('portal.tickets.create') }}"><x-isp.icon name="add" />Lapor gangguan atau buat tiket</a>

    <h2 class="isp-section-title">Tiket aktif</h2>
    @forelse ($active as $ticket)
        <a class="isp-card isp-portal-ticket" href="{{ route('portal.tickets.show', $ticket->code) }}">
            <span class="isp-head-row">
                <span class="isp-ticket__code">{{ $ticket->code }}</span>
                @include('helpdesk::portal._status', ['ticket' => $ticket])
            </span>
            <strong class="isp-portal-ticket__subject">{{ $ticket->subject }}</strong>
            <small>Dibuat {{ $ticket->created_at->setTimezone($tz)->locale('id')->translatedFormat('j M Y, H.i') }} · {{ $categories[$ticket->category_id] ?? 'Umum' }}</small>
        </a>
    @empty
        <div class="isp-empty">
            <x-isp.icon name="task_alt" />
            <h2>Tidak ada tiket aktif</h2>
            <p>Bila internet bermasalah, buat tiket. Tim kami membalas di sini.</p>
        </div>
    @endforelse

    @if ($resolved->isNotEmpty())
        <h2 class="isp-section-title">Riwayat tiket</h2>
        <ul class="isp-card isp-portal-rows">
            @foreach ($resolved as $ticket)
                <li>
                    <a href="{{ route('portal.tickets.show', $ticket->code) }}">
                        <span>
                            <strong>{{ $ticket->subject }}</strong>
                            <small><span class="isp-num">{{ $ticket->code }}</span> · selesai {{ $ticket->resolved_at?->setTimezone($tz)->locale('id')->translatedFormat('j M Y') ?? '' }}</small>
                        </span>
                        <x-isp.icon name="chevron_right" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.portal>
