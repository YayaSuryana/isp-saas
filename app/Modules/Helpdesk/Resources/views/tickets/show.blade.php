@use('App\Modules\Helpdesk\Services\TicketPriority')
@use('App\Modules\Helpdesk\Services\TicketService')
@use('App\Modules\Helpdesk\Services\TicketStatus')
@php
    $priority = TicketPriority::from($ticket->priority);
    $status = TicketStatus::from($ticket->status);
    $left = TicketService::secondsLeft($ticket);
    $local = fn ($at) => $at?->copy()->setTimezone($timezone)->locale('id');
    $canUpdate = auth()->user()->can('helpdesk.update');
@endphp
<x-layouts.admin :title="'Tiket '.$ticket->code">
    <x-isp.page-header :title="$ticket->subject" :description="$ticket->code.' · dibuat '.$local($ticket->created_at)->translatedFormat('j M Y H:i T')">
        <x-slot:actions>
            <a href="{{ route('tickets.index') }}" class="btn btn-outline-secondary"><x-isp.icon name="arrow_back" />Daftar tiket</a>
        </x-slot:actions>
    </x-isp.page-header>
    <x-isp.flash />

    <div class="isp-ticket-status">
        <x-isp.badge :status="$priority->tone()">{{ $priority->label() }}</x-isp.badge>
        <x-isp.badge :status="$status->tone()" :dot="true">{{ $status->label() }}</x-isp.badge>
        @if ($left === null)
            <span class="text-muted isp-num">Selesai {{ $local($ticket->resolved_at)?->translatedFormat('j M Y H:i T') }}</span>
        @elseif ($left < 0)
            <x-isp.badge status="danger"><x-isp.icon name="timer" />Lewat SLA {{ TicketService::formatDuration($left) }}</x-isp.badge>
        @else
            <x-isp.badge :status="$left < 3600 ? 'warning' : 'info'"><x-isp.icon name="timer" />Sisa {{ TicketService::formatDuration($left) }}</x-isp.badge>
        @endif
        @if ($linkedGamas)
            <a href="{{ route('tickets.gamas.show', $linkedGamas) }}" class="isp-badge isp-badge--danger"><x-isp.icon name="campaign" />GAMAS: {{ $linkedGamas->title }}</a>
        @endif
    </div>

    <div class="row">
        <div class="col-lg-8 mb-4">
            <section class="isp-panel mb-4" aria-labelledby="ticket-description">
                <div class="isp-panel__head">
                    <h2 class="isp-panel__title" id="ticket-description">Keluhan</h2>
                </div>
                <div class="isp-panel__body">
                    <p class="mb-0 isp-prewrap">{{ $ticket->description ?: 'Tanpa deskripsi.' }}</p>
                </div>
            </section>

            <section class="isp-panel" id="percakapan" aria-labelledby="ticket-thread">
                <div class="isp-panel__head">
                    <div>
                        <h2 class="isp-panel__title" id="ticket-thread">Percakapan</h2>
                        <p class="isp-panel__description">Catatan internal hanya terlihat oleh petugas.</p>
                    </div>
                </div>
                @if ($replies->isEmpty())
                    <x-isp.empty-state title="Belum ada balasan" icon="forum" />
                @else
                    <ol class="isp-thread">
                        @foreach ($replies as $reply)
                            <li @class(['isp-thread__item', 'isp-thread__item--internal' => $reply->is_internal])>
                                <div class="isp-thread__meta">
                                    <strong>{{ $reply->customer_id ? ($customer['name'] ?? 'Pelanggan') : ($users[$reply->user_id]['name'] ?? 'Pengguna') }}</strong>
                                    @if ($reply->customer_id)
                                        <x-isp.badge status="info">Pelanggan, lewat portal</x-isp.badge>
                                    @endif
                                    @if ($reply->is_internal)
                                        <x-isp.badge status="warning"><x-isp.icon name="lock" />Catatan internal</x-isp.badge>
                                    @endif
                                    <span class="isp-num">{{ $local($reply->created_at)->translatedFormat('j M H:i') }}</span>
                                </div>
                                <p class="isp-thread__message isp-prewrap">{{ $reply->message }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
                @if ($canUpdate)
                    <form method="POST" action="{{ route('tickets.replies.store', $ticket) }}" class="isp-thread__form" novalidate>
                        @csrf
                        <x-isp.form.textarea name="message" label="Tulis balasan" rows="3" required maxlength="5000" />
                        <div class="isp-thread__actions">
                            <x-isp.form.checkbox name="is_internal" label="Catatan internal (tidak terlihat pelanggan)" />
                            <button type="submit" class="btn btn-primary">Kirim</button>
                        </div>
                    </form>
                @endif
            </section>
        </div>

        <div class="col-lg-4 mb-4">
            <section class="isp-panel mb-4" aria-labelledby="ticket-facts">
                <div class="isp-panel__head">
                    <h2 class="isp-panel__title" id="ticket-facts">Data tiket</h2>
                </div>
                <dl class="isp-facts isp-facts--single">
                    <div><dt>Pelanggan</dt><dd>{{ $customer['name'] ?? '–' }} <span class="text-muted isp-num">{{ $customer['code'] ?? '' }}</span></dd></div>
                    <div><dt>Telepon</dt><dd class="isp-num">{{ $customer['phone'] ?? '–' }}</dd></div>
                    <div><dt>Kategori</dt><dd>{{ $category }}</dd></div>
                    <div><dt>Cabang</dt><dd>{{ $branch }}</dd></div>
                    <div><dt>Teknisi</dt><dd>{{ $users[$ticket->assigned_to]['name'] ?? 'Belum ditugaskan' }}</dd></div>
                    <div><dt>Batas SLA</dt><dd class="isp-num">{{ $local($ticket->due_at)?->translatedFormat('j M Y H:i T') ?? '–' }}</dd></div>
                </dl>
            </section>

            @if ($canUpdate)
                <section class="isp-panel" aria-labelledby="ticket-update">
                    <div class="isp-panel__head">
                        <h2 class="isp-panel__title" id="ticket-update">Penanganan</h2>
                    </div>
                    <form method="POST" action="{{ route('tickets.update', $ticket) }}" class="isp-panel__body" novalidate>
                        @csrf
                        @method('PATCH')
                        <x-isp.form.select name="status" label="Status" :options="collect(TicketStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()" :value="$ticket->status" required />
                        <x-isp.form.select name="priority" label="Prioritas" :options="collect(TicketPriority::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()" :value="$ticket->priority" required
                            help="Mengubah prioritas menghitung ulang batas SLA dari waktu tiket dibuat." />
                        <x-isp.form.select name="assigned_to" label="Teknisi" :options="$technicians" :value="$ticket->assigned_to" placeholder="Belum ditugaskan" />
                        <x-isp.form.select name="gamas_id" label="Bagian dari GAMAS" :options="$gamasOptions + ($linkedGamas ? [$linkedGamas->id => $linkedGamas->title] : [])" :value="$ticket->gamas_id" placeholder="Tidak terkait"
                            help="Tiket ikut selesai otomatis saat GAMAS ditandai pulih." />
                        <button type="submit" class="btn btn-primary btn-block">Simpan</button>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-layouts.admin>
