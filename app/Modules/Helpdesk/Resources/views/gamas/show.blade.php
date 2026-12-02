@use('App\Modules\Helpdesk\Services\DeliveryStatus')
@use('App\Modules\Helpdesk\Services\TicketStatus')
@php
    $local = fn ($at) => $at?->copy()->setTimezone($timezone)->locale('id');
    $active = $gamas->status === 'active';
    $canManage = auth()->user()->can('helpdesk.gamas.broadcast');
    $number = fn (int $value): string => number_format($value, 0, ',', '.');
@endphp
<x-layouts.admin :title="'GAMAS · '.$gamas->title">
    <x-isp.page-header :title="$gamas->title" :description="$areaName.' · sejak '.$local($gamas->start_time)->translatedFormat('j M Y H:i T')">
        <x-slot:actions>
            <a href="{{ route('tickets.gamas.index') }}" class="btn btn-outline-secondary"><x-isp.icon name="arrow_back" />Daftar GAMAS</a>
        </x-slot:actions>
    </x-isp.page-header>
    <x-isp.flash />

    <div class="row">
        <div class="col-lg-8 mb-4">
            <section class="isp-panel mb-4" aria-labelledby="gamas-facts">
                <div class="isp-panel__head">
                    <h2 class="isp-panel__title" id="gamas-facts">Gangguan</h2>
                    @if ($active)
                        <x-isp.badge status="danger" :dot="true">Berlangsung</x-isp.badge>
                    @else
                        <x-isp.badge status="success" :dot="true">Pulih</x-isp.badge>
                    @endif
                </div>
                <dl class="isp-facts">
                    <div><dt>Area</dt><dd>{{ $areaName }}</dd></div>
                    <div><dt>Pelanggan aktif di area</dt><dd class="isp-num">{{ $number($affected) }}</dd></div>
                    <div><dt>Mulai</dt><dd class="isp-num">{{ $local($gamas->start_time)->translatedFormat('j M Y H:i T') }}</dd></div>
                    <div><dt>{{ $active ? 'Perkiraan pulih' : 'Pulih' }}</dt><dd class="isp-num">{{ $local($active ? $gamas->estimated_resolve_time : $gamas->resolved_at)?->translatedFormat('j M Y H:i T') ?? 'Belum diketahui' }}</dd></div>
                    @if ($gamas->description)
                        <div class="isp-facts__wide"><dt>Deskripsi</dt><dd>{{ $gamas->description }}</dd></div>
                    @endif
                </dl>
            </section>

            @foreach ($broadcasts as $broadcast)
                @php($state = $progress[$broadcast->id])
                <section class="isp-panel mb-4" aria-labelledby="broadcast-{{ $broadcast->id }}">
                    <div class="isp-panel__head">
                        <div>
                            <h2 class="isp-panel__title" id="broadcast-{{ $broadcast->id }}">{{ $broadcast->kind->label() }}</h2>
                            <p class="isp-panel__description isp-num">
                                {{ $broadcast->batch_size }} pesan per batch, jeda {{ $broadcast->batch_delay }} detik + acak 0–{{ $broadcast->jitter }} detik
                            </p>
                        </div>
                        <x-isp.badge :status="$broadcast->status->isRunning() ? 'info' : ($broadcast->status->value === 'cancelled' ? null : 'success')" :dot="true">{{ $broadcast->status->label() }}</x-isp.badge>
                    </div>
                    <div class="isp-panel__body">
                        <div class="isp-progress" role="progressbar" aria-label="Progres {{ strtolower($broadcast->kind->label()) }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $state['percent'] }}">
                            <div class="isp-progress__bar" style="width: {{ $state['percent'] }}%"></div>
                        </div>
                        <p class="isp-broadcast__summary isp-num">
                            <strong>{{ $number($state['counts']['sent']) }}</strong> terkirim dari {{ $number($state['total']) }}
                            @foreach (['pending', 'failed', 'uncertain', 'skipped', 'cancelled'] as $key)
                                @if ($state['counts'][$key] > 0)
                                    · {{ $number($state['counts'][$key]) }} {{ strtolower(DeliveryStatus::from($key)->label()) }}
                                @endif
                            @endforeach
                        </p>
                        @if ($broadcast->status->isRunning())
                            <p class="text-muted small mb-0 isp-num">
                                @if ($broadcast->status->value === 'preparing')
                                    Menyusun daftar penerima…
                                @elseif ($state['eta'])
                                    Batch berikutnya {{ $local($broadcast->next_batch_at)->translatedFormat('H:i:s') }} · perkiraan selesai {{ $local($state['eta'])->translatedFormat('H:i') }}
                                @endif
                            </p>
                            @if ($canManage)
                                <form method="POST" action="{{ route('tickets.gamas.broadcasts.cancel', [$gamas, $broadcast]) }}" class="mt-3">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><x-isp.icon name="block" />Batalkan siaran</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </section>
            @endforeach

            <x-isp.table class="isp-table-stack" title="Penerima" :description="$logs->total().' pesan'" :paginator="$logs"
                empty-title="Belum ada penerima" :empty-text="$broadcasts->isEmpty() ? 'GAMAS ini ditetapkan tanpa pemberitahuan.' : 'Tidak ada penerima dengan status ini.'">
                <x-slot:actions>
                    <form method="GET" action="{{ route('tickets.gamas.show', $gamas) }}" class="isp-table-filter">
                        <label for="delivery-status" class="sr-only">Status kirim</label>
                        <select id="delivery-status" name="delivery" class="custom-select" data-isp-autosubmit>
                            <option value="">Semua status</option>
                            @foreach (DeliveryStatus::cases() as $option)
                                <option value="{{ $option->value }}" @selected($statusFilter === $option)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    </form>
                </x-slot:actions>
                <x-slot:head>
                    <th scope="col">Pelanggan</th>
                    <th scope="col">Pesan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Waktu kirim</th>
                </x-slot:head>
                @foreach ($logs as $log)
                    @php($delivery = DeliveryStatus::from($log->status))
                    <tr>
                        <td>
                            {{ $customers[$log->customer_id]['name'] ?? '–' }}
                            <span class="isp-table__sub isp-num">{{ $log->payload['recipient'] ?? 'Tanpa nomor' }}</span>
                        </td>
                        <td data-label="Pesan">{{ $log->template === 'gamas_recovered' ? 'Pulih' : 'Gangguan' }}</td>
                        <td data-label="Status">
                            <x-isp.badge :status="$delivery->tone()" :dot="true">{{ $delivery->label() }}</x-isp.badge>
                            @if ($log->error)
                                <span class="isp-table__sub">{{ $log->error }}</span>
                            @endif
                        </td>
                        <td class="isp-num text-nowrap" data-label="Dikirim">{{ $local($log->sent_at)?->translatedFormat('j M H:i:s') ?? '–' }}</td>
                    </tr>
                @endforeach
            </x-isp.table>
        </div>

        <div class="col-lg-4 mb-4">
            @if ($active && $canManage)
                <section class="isp-panel mb-4" aria-labelledby="gamas-resolve">
                    <div class="isp-panel__head">
                        <h2 class="isp-panel__title" id="gamas-resolve">Tandai pulih</h2>
                    </div>
                    <form method="POST" action="{{ route('tickets.gamas.resolve', $gamas) }}" class="isp-panel__body">
                        @csrf
                        <p class="small text-muted">Pemberitahuan gangguan yang belum terkirim dibatalkan, dan {{ $tickets->where('status', '!=', 'resolved')->count() }} tiket terkait ikut selesai.</p>
                        <x-isp.form.checkbox name="notify" label="Kirim pemberitahuan pulih ke pelanggan yang sudah menerima pemberitahuan gangguan" :checked="true" />
                        <button type="submit" class="btn btn-primary btn-block"><x-isp.icon name="task_alt" />Tandai pulih</button>
                    </form>
                </section>
            @endif

            <section class="isp-panel" aria-labelledby="gamas-tickets">
                <div class="isp-panel__head">
                    <div>
                        <h2 class="isp-panel__title" id="gamas-tickets">Tiket terkait</h2>
                        <p class="isp-panel__description">Ditautkan dari halaman tiket.</p>
                    </div>
                </div>
                @if ($tickets->isEmpty())
                    <x-isp.empty-state title="Belum ada tiket" icon="confirmation_number" />
                @else
                    <ul class="isp-alert-list">
                        @foreach ($tickets as $ticket)
                            @php($ticketStatus = TicketStatus::from($ticket->status))
                            <li class="isp-alert-list__item">
                                <div class="isp-alert-list__main">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="isp-alert-list__title isp-num">{{ $ticket->code }}</a>
                                    <p class="isp-alert-list__error">{{ $ticket->subject }}</p>
                                </div>
                                <x-isp.badge :status="$ticketStatus->tone()" :dot="true">{{ $ticketStatus->label() }}</x-isp.badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
