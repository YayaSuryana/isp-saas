@php
    $time = fn ($moment): string => \Carbon\CarbonImmutable::instance($moment)->setTimezone($timezone)->locale('id')->translatedFormat('j M, H.i T');
@endphp
<x-layouts.teknisi title="GAMAS" heading="Gangguan massal" subheading="GAMAS yang masih berlangsung di area Anda" nav="gamas">
    @forelse ($items as $gamas)
        <section class="isp-card isp-gamas" aria-labelledby="gamas-{{ $gamas->id }}">
            <div class="isp-gamas__head">
                <span class="isp-badge isp-badge--danger"><x-isp.icon name="campaign" />GAMAS aktif</span>
                @if ($areas[$gamas->area_id] ?? null)
                    <span class="isp-badge">Area {{ $areas[$gamas->area_id] }}</span>
                @endif
            </div>
            <h2 class="isp-card__title" id="gamas-{{ $gamas->id }}">{{ $gamas->title }}</h2>
            @if ($gamas->description)
                <p class="isp-card__meta">{{ $gamas->description }}</p>
            @endif
            <dl class="isp-facts">
                <div><dt>Pelanggan terdampak</dt><dd>{{ number_format($affected[$gamas->id] ?? 0, 0, ',', '.') }}</dd></div>
                <div><dt>Tiket tertaut</dt><dd>{{ $linked[$gamas->id] ?? 0 }}</dd></div>
                <div><dt>Mulai</dt><dd>{{ $time($gamas->start_time) }}</dd></div>
                <div><dt>Estimasi pulih</dt><dd>{{ $gamas->estimated_resolve_time ? $time($gamas->estimated_resolve_time) : 'Belum ada' }}</dd></div>
            </dl>
        </section>
    @empty
        <div class="isp-empty">
            <x-isp.icon name="task_alt" />
            <h2>Tidak ada gangguan massal</h2>
            <p>Semua area Anda berjalan normal.</p>
        </div>
    @endforelse
</x-layouts.teknisi>
