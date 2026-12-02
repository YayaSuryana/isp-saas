@php
    $types = [
        'router_disconnect' => 'Putus sesi',
        'radius_sync' => 'RADIUS',
        'isolation' => 'Isolir',
        'restoration' => 'Buka isolir',
    ];
    $number = fn (int $value): string => number_format($value, 0, ',', '.');
@endphp
<x-layouts.admin title="System Status">
    <x-isp.page-header title="System Status" description="Peringatan job antrean yang gagal dan jalannya isolir otomatis hari ini." />
    <x-isp.flash />
    @error('alert')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if ($isolation === null && $alerts === null && $queue === null)
        <div class="isp-panel">
            <x-isp.empty-state title="Tidak ada status untuk peran Anda" icon="sensors">
                Peringatan sistem ditangani NOC dan Admin Cabang.
            </x-isp.empty-state>
        </div>
    @endif

    @if ($isolation !== null)
        <div class="row">
            <div class="col-md-4 mb-4">
                <x-isp.stat-card label="Diisolir hari ini" icon="block" tone="danger" :value="$number($isolation['isolatedToday'])"
                    :hint="$isolation['ranToday'] ? $number($isolation['isolationsQueued']).' diantrekan pada putaran hari ini' : 'Putaran hari ini mulai pukul '.$isolation['time']" />
            </div>
            <div class="col-md-4 mb-4">
                <x-isp.stat-card label="Dibuka hari ini" icon="lock_open" tone="success" :value="$number($isolation['restoredToday'])" hint="Setelah lunas atau tidak lagi menunggak" />
            </div>
            <div class="col-md-4 mb-4">
                <x-isp.stat-card label="Isolir otomatis berjalan" icon="schedule" tone="warning" :value="$number($isolation['isolatedNow'])"
                    :hint="'Tenggang '.$isolation['graceDays'].' hari setelah jatuh tempo · pukul '.$isolation['time'].' '.$isolation['zone']" />
            </div>
        </div>
    @endif

    @if ($alerts !== null)
        <section class="isp-panel mb-4" aria-labelledby="alerts-heading">
            <div class="isp-panel__head">
                <div>
                    <h2 class="isp-panel__title" id="alerts-heading">Peringatan</h2>
                    <p class="isp-panel__description">{{ $alerts->isEmpty() ? 'Tidak ada yang perlu ditindaklanjuti.' : $alerts->count().' belum selesai' }}</p>
                </div>
            </div>
            @if ($alerts->isEmpty())
                <x-isp.empty-state title="Tidak ada peringatan" icon="task_alt">Job yang gagal setelah 5 kali percobaan muncul di sini.</x-isp.empty-state>
            @else
                <ul class="isp-alert-list">
                    @foreach ($alerts as $alert)
                        <li class="isp-alert-list__item">
                            <div class="isp-alert-list__main">
                                <p class="isp-alert-list__title">{{ $alert->title }}</p>
                                @if ($alert->error)
                                    <p class="isp-alert-list__error">{{ $alert->error }}</p>
                                @endif
                                <p class="isp-alert-list__meta">
                                    <x-isp.badge status="danger">{{ $types[$alert->type] ?? $alert->type }}</x-isp.badge>
                                    <span class="isp-num">{{ $alert->last_seen_at->locale('id')->diffForHumans() }}@if ($alert->occurrences > 1) · {{ $alert->occurrences }} kali @endif</span>
                                </p>
                            </div>
                            <div class="isp-alert-list__actions">
                                @if ($alert->failed_job_uuid)
                                    <form method="POST" action="{{ route('system-status.alerts.retry', $alert) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary"><x-isp.icon name="replay" />Coba lagi</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('system-status.alerts.dismiss', $alert) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary"><x-isp.icon name="task_alt" />Tandai selesai</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    @if ($queue !== null)
        <section class="isp-panel" aria-labelledby="queue-heading">
            <div class="isp-panel__head">
                <div>
                    <h2 class="isp-panel__title" id="queue-heading">Antrean server</h2>
                    <p class="isp-panel__description">Semua tenant. Hanya terlihat oleh Superadmin.</p>
                </div>
                <x-isp.badge :status="$queue['busy'] ? 'danger' : 'success'" :dot="true">{{ $queue['busy'] ? 'Menumpuk' : 'Normal' }}</x-isp.badge>
            </div>
            <dl class="isp-facts">
                <div><dt>Job menunggu</dt><dd class="isp-num">{{ $number($queue['pending']) }}</dd></div>
                <div><dt>Job gagal (failed_jobs)</dt><dd class="isp-num">{{ $number($queue['failed']) }}</dd></div>
            </dl>
        </section>
    @endif
</x-layouts.admin>
