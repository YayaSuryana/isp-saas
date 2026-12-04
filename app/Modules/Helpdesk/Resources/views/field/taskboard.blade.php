@php
    use App\Modules\Helpdesk\Http\Controllers\Field\FieldPresenter;
    use App\Modules\Helpdesk\Http\Controllers\Field\TaskboardController;
    use App\Modules\Helpdesk\Services\TicketPriority;
    use App\Modules\Helpdesk\Services\TicketStatus;

    $user = auth()->user();
    $filter = fn (array $changes): string => route('teknisi.index', array_filter([
        'status' => $status === 'active' ? null : $status,
        'priority' => $priority?->value,
        'q' => $search === '' ? null : $search,
        ...$changes,
    ], fn ($value) => $value !== null && $value !== '' && $value !== 'active'));
    $time = fn ($moment): string => \Carbon\CarbonImmutable::instance($moment)->setTimezone($timezone)->format('H.i T');
@endphp
<x-layouts.teknisi title="Tiket saya" :heading="$user->name" :subheading="'Teknisi'.($branch ? ' · '.$branch : '')">

    @if ($gamas)
        <section class="isp-card isp-gamas" aria-labelledby="gamas-title">
            <div class="isp-gamas__head">
                <span class="isp-badge isp-badge--danger"><x-isp.icon name="campaign" />GAMAS aktif</span>
                @if ($gamasArea)
                    <span class="isp-badge">Area {{ $gamasArea }}</span>
                @endif
            </div>
            <h2 class="isp-card__title" id="gamas-title">{{ $gamas->title }}</h2>
            @if ($gamas->description)
                <p class="isp-card__meta">{{ $gamas->description }}</p>
            @endif
            <dl class="isp-facts">
                <div><dt>Pelanggan terdampak</dt><dd>{{ number_format($gamasAffected, 0, ',', '.') }}</dd></div>
                <div><dt>Tiket tertaut</dt><dd>{{ $gamasTickets }}</dd></div>
                <div><dt>Mulai</dt><dd>{{ $time($gamas->start_time) }}</dd></div>
                <div><dt>Estimasi pulih</dt><dd>{{ $gamas->estimated_resolve_time ? $time($gamas->estimated_resolve_time) : 'Belum ada' }}</dd></div>
            </dl>
            <p class="isp-note">Tiket pelanggan yang tertaut selesai otomatis saat NOC menandai GAMAS pulih.</p>
        </section>
    @endif

    <div class="isp-stats">
        <section class="isp-card" aria-labelledby="stat-aktif">
            <p class="isp-stat__label" id="stat-aktif">Tiket aktif</p>
            <p class="isp-stat__value">{{ $statusCounts['active'] }} <small>tiket</small></p>
            <p class="isp-stat__detail">{{ collect(TicketPriority::cases())->map(fn ($case) => ($activeByPriority[$case->value] ?? 0).' '.$case->label())->implode(' · ') }}</p>
        </section>
        <section class="isp-card" aria-labelledby="stat-selesai">
            <p class="isp-stat__label" id="stat-selesai">Selesai hari ini</p>
            <p class="isp-stat__value">{{ $resolvedCount }} <small>tiket</small></p>
            <p class="isp-stat__detail">{{ $resolvedCount === 0 ? 'Belum ada yang selesai' : $resolvedOnTime.' dari '.$resolvedCount.' dalam batas SLA' }}</p>
        </section>
    </div>

    <form class="isp-search" method="GET" action="{{ route('teknisi.index') }}" role="search">
        <label class="isp-sr-only" for="cari">Cari tiket</label>
        <x-isp.icon name="search" />
        @if ($status !== 'active')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        @if ($priority)
            <input type="hidden" name="priority" value="{{ $priority->value }}">
        @endif
        <input class="form-control isp-input" id="cari" name="q" type="search" value="{{ $search }}" placeholder="Cari tiket atau pelanggan" autocomplete="off" enterkeyhint="search">
    </form>

    <nav class="isp-chips" aria-label="Saring status">
        @foreach (TaskboardController::STATUSES as $value => $label)
            <a @class(['isp-chip', 'is-active' => $status === $value]) href="{{ $filter(['status' => $value]) }}" @if ($status === $value) aria-current="true" @endif>{{ $label }} ({{ $statusCounts[$value] }})</a>
        @endforeach
    </nav>
    <nav class="isp-chips" aria-label="Saring prioritas">
        <a @class(['isp-chip', 'is-active' => $priority === null]) href="{{ $filter(['priority' => null]) }}" @if ($priority === null) aria-current="true" @endif>Semua prioritas</a>
        @foreach (TicketPriority::cases() as $case)
            <a @class(['isp-chip', 'is-active' => $priority === $case]) href="{{ $filter(['priority' => $case->value]) }}" @if ($priority === $case) aria-current="true" @endif>{{ $case->label() }} ({{ $priorityCounts[$case->value] ?? 0 }})</a>
        @endforeach
    </nav>

    <div class="isp-list-head">
        <h2 class="isp-section-title">Tiket saya</h2>
        <p>{{ $status === 'resolved' ? 'Urut: terakhir selesai' : 'Urut: batas SLA terdekat' }}</p>
    </div>

    @forelse ($groups as $groupLabel => $group)
        <h3 class="isp-group-title">{{ $groupLabel }} ({{ $group->count() }})</h3>
        <div class="isp-ticket-grid">
            @foreach ($group as $ticket)
                @php
                    $customer = $customers[$ticket->customer_id] ?? null;
                    $ticketPriority = TicketPriority::from($ticket->priority);
                    $sla = FieldPresenter::sla($ticket, $timezone);
                    $badge = FieldPresenter::status($ticket);
                    $odp = $odps[$ticket->customer_id] ?? null;
                    $phone = FieldPresenter::phoneLinks($customer['phone'] ?? null);
                    $package = $customer && $customer['packageId'] ? ($packages[$customer['packageId']] ?? null) : null;
                @endphp
                <article @class(['isp-card', 'isp-ticket', 'isp-ticket--critical' => $ticketPriority === TicketPriority::Critical && $ticket->status !== TicketStatus::Resolved->value])>
                    <div class="isp-ticket__top">
                        <span><span class="isp-ticket__code">{{ $ticket->code }}</span> <span @class(['isp-badge', 'isp-badge--'.$ticketPriority->tone() => $ticketPriority->tone()])>{{ $ticketPriority->label() }}</span></span>
                        @if ($sla)
                            <span @class(['isp-sla', 'isp-sla--urgent' => $sla['tone'] === 'urgent', 'isp-sla--late' => $sla['tone'] === 'late'])><x-isp.icon :name="$sla['icon']" />{{ $sla['label'] }}</span>
                        @endif
                    </div>
                    <div class="isp-ticket__who">
                        <div>
                            <h4 class="isp-card__title">{{ $customer['name'] ?? 'Pelanggan' }}</h4>
                            <p class="isp-card__meta isp-num">{{ collect([$customer['code'] ?? null, $package])->filter()->implode(' · ') }}</p>
                        </div>
                        <span @class(['isp-badge', 'isp-badge--'.$badge['tone'] => $badge['tone']])><span class="isp-badge__dot"></span>{{ $badge['label'] }}</span>
                    </div>
                    @if ($odp || ($customer['address'] ?? null))
                        <div class="isp-odp">
                            @if ($odp)
                                <div class="isp-odp__row"><x-isp.icon name="hub" /><span><span class="isp-odp__code">{{ $odp['code'] }}</span>@if ($odp['name']) · {{ $odp['name'] }}@endif</span></div>
                            @endif
                            @if ($customer['address'] ?? null)
                                <div class="isp-odp__row"><x-isp.icon name="location_on" /><span>{{ $customer['address'] }}</span></div>
                            @endif
                        </div>
                    @endif
                    <p class="isp-ticket__subject">{{ $ticket->subject }}</p>
                    <div class="isp-actions">
                        @if ($phone)
                            <a class="isp-btn isp-btn--outline isp-btn--square" href="tel:{{ $phone['tel'] }}" aria-label="Telepon {{ $customer['name'] }}"><x-isp.icon name="call" /></a>
                        @endif
                        @if ($ticket->status === TicketStatus::InProgress->value)
                            <a class="isp-btn isp-btn--primary isp-btn--grow" href="{{ route('teknisi.tickets.show', $ticket->code) }}"><x-isp.icon name="construction" />Lanjutkan pengerjaan</a>
                        @elseif ($ticket->status === TicketStatus::Open->value)
                            <a class="isp-btn isp-btn--outline isp-btn--grow" href="{{ route('teknisi.tickets.show', $ticket->code) }}"><x-isp.icon name="play_arrow" />Mulai kerjakan</a>
                        @else
                            <a class="isp-btn isp-btn--outline isp-btn--grow" href="{{ route('teknisi.tickets.show', $ticket->code) }}">Lihat detail</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @empty
        <div class="isp-empty">
            <x-isp.icon name="search_off" />
            @if ($search !== '' || $priority || $status !== 'active')
                <h2>Tidak ada tiket yang cocok</h2>
                <p>Ubah kata kunci atau saringan untuk melihat tiket lain.</p>
                <a class="isp-btn isp-btn--outline mt-3" href="{{ route('teknisi.index') }}">Tampilkan semua tiket aktif</a>
            @else
                <h2>Belum ada tiket untuk Anda</h2>
                <p>Tiket yang ditugaskan Helpdesk atau NOC muncul di sini.</p>
            @endif
        </div>
    @endforelse
</x-layouts.teknisi>
