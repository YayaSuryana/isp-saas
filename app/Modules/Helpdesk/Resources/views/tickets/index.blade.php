@use('App\Modules\Helpdesk\Http\Controllers\TicketController')
@use('App\Modules\Helpdesk\Services\TicketPriority')
@use('App\Modules\Helpdesk\Services\TicketService')
@use('App\Modules\Helpdesk\Services\TicketStatus')
@php
    $number = fn (int $value): string => number_format($value, 0, ',', '.');
    $local = fn ($at) => $at?->copy()->setTimezone($timezone)->locale('id');
@endphp
<x-layouts.admin title="Tickets">
    <x-isp.page-header title="Tiket & Gangguan" description="Keluhan pelanggan, penugasan teknisi, dan batas waktu penyelesaian (SLA).">
        @can('helpdesk.create')
            <x-slot:actions>
                <a href="{{ route('tickets.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Buat tiket</a>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    <x-isp.helpdesk-tabs active="tickets" />
    <x-isp.flash />

    @foreach ($activeGamas as $item)
        <a href="{{ route('tickets.gamas.show', $item) }}" class="isp-gamas-banner">
            <span class="isp-tile isp-tile--danger"><x-isp.icon name="campaign" /></span>
            <span class="isp-gamas-banner__body">
                <span class="isp-gamas-banner__label">GAMAS berlangsung · {{ $areaNames[$item->area_id] ?? '' }}</span>
                <span class="isp-gamas-banner__title">{{ $item->title }}</span>
                <span class="isp-gamas-banner__meta isp-num">
                    Dampak {{ $number($affected[$item->id] ?? 0) }} pelanggan · sejak {{ $local($item->start_time)->translatedFormat('j M H:i') }}
                    @if ($item->estimated_resolve_time)
                        · est. pulih {{ $local($item->estimated_resolve_time)->translatedFormat('j M H:i T') }}
                    @endif
                </span>
            </span>
            <x-isp.icon name="chevron_right" class="isp-gamas-banner__chevron" />
        </a>
    @endforeach

    <div class="row">
        <div class="col-md-4 mb-4">
            <x-isp.stat-card label="Tiket aktif" icon="confirmation_number" :value="$number($stats['active'])" hint="Open dan In Progress" />
        </div>
        <div class="col-md-4 mb-4">
            <a href="{{ route('tickets.index', ['status' => 'late']) }}" @class(['isp-stat-link', 'is-active' => $status === 'late']) @if ($status === 'late') aria-current="true" @endif>
                <x-isp.stat-card label="Lewat SLA" icon="timer" tone="danger" :value="$number($stats['late'])" hint="Belum selesai melewati batas waktu" />
            </a>
        </div>
        <div class="col-md-4 mb-4">
            <x-isp.stat-card label="Selesai hari ini" icon="task_alt" tone="success" :value="$number($stats['resolvedToday'])" />
        </div>
    </div>

    <x-isp.table class="isp-table-stack" title="Daftar tiket" :description="$tickets->total().' tiket · diurutkan dari SLA paling mendesak'" :paginator="$tickets"
        empty-title="Tidak ada tiket" :empty-text="$search !== '' || $priority || $mine || ! in_array($status, ['active'], true) ? 'Tidak ada tiket yang cocok dengan saringan ini.' : 'Tiket baru muncul di sini setelah dibuat dari tombol Buat tiket.'">
        <x-slot:actions>
            <form method="GET" action="{{ route('tickets.index') }}" class="isp-table-filter" role="search">
                <label for="ticket-status" class="sr-only">Status</label>
                <select id="ticket-status" name="status" class="custom-select" data-isp-autosubmit>
                    @foreach (TicketController::FILTERS as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="ticket-priority" class="sr-only">Prioritas</label>
                <select id="ticket-priority" name="priority" class="custom-select" data-isp-autosubmit>
                    <option value="">Semua prioritas</option>
                    @foreach (TicketPriority::cases() as $option)
                        <option value="{{ $option->value }}" @selected($priority === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <label for="ticket-assigned" class="sr-only">Teknisi</label>
                <select id="ticket-assigned" name="assigned" class="custom-select" data-isp-autosubmit>
                    <option value="">Semua teknisi</option>
                    <option value="me" @selected($mine)>Ditugaskan ke saya</option>
                </select>
                <div class="isp-table-search">
                    <label for="ticket-search" class="sr-only">Cari tiket</label>
                    <x-isp.icon name="search" />
                    <input type="search" id="ticket-search" name="q" value="{{ $search }}" class="form-control" placeholder="No. tiket, subjek, pelanggan">
                </div>
            </form>
        </x-slot:actions>
        <x-slot:head>
            <th scope="col">Tiket</th>
            <th scope="col">Pelanggan</th>
            <th scope="col">Prioritas</th>
            <th scope="col">Teknisi</th>
            <th scope="col">SLA</th>
            <th scope="col">Status</th>
        </x-slot:head>
        @foreach ($tickets as $ticket)
            @php
                $customer = $customers[$ticket->customer_id] ?? ['name' => '–', 'code' => ''];
                $ticketPriority = TicketPriority::from($ticket->priority);
                $ticketStatus = TicketStatus::from($ticket->status);
                $left = TicketService::secondsLeft($ticket);
            @endphp
            <tr>
                <td>
                    <a href="{{ route('tickets.show', $ticket) }}" class="isp-table__name isp-num text-nowrap">{{ $ticket->code }}</a>
                    <span class="isp-table__sub">{{ $ticket->subject }}</span>
                </td>
                <td>
                    {{ $customer['name'] }}
                    <span class="isp-table__sub">{{ $customer['code'] }}</span>
                </td>
                <td data-label="Prioritas"><x-isp.badge :status="$ticketPriority->tone()">{{ $ticketPriority->label() }}</x-isp.badge></td>
                <td data-label="Teknisi">{{ $technicians[$ticket->assigned_to]['name'] ?? 'Belum ditugaskan' }}</td>
                <td class="isp-num text-nowrap" data-label="SLA">
                    @if ($left === null)
                        <span class="text-muted">Selesai {{ $local($ticket->resolved_at)?->translatedFormat('j M H:i') }}</span>
                    @elseif ($left < 0)
                        <x-isp.badge status="danger"><x-isp.icon name="timer" />Lewat {{ TicketService::formatDuration($left) }}</x-isp.badge>
                    @else
                        <x-isp.badge :status="$left < 3600 ? 'warning' : null"><x-isp.icon name="timer" />{{ TicketService::formatDuration($left) }} tersisa</x-isp.badge>
                    @endif
                </td>
                <td data-label="Status"><x-isp.badge :status="$ticketStatus->tone()" :dot="true">{{ $ticketStatus->label() }}</x-isp.badge></td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
