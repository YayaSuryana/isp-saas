@php
    use App\Modules\Helpdesk\Http\Controllers\Field\FieldPresenter;
    use App\Modules\Helpdesk\Http\Controllers\Field\FieldTicketController;
    use App\Modules\Helpdesk\Services\TicketPriority;
    use Carbon\CarbonImmutable;

    $local = fn ($moment, string $format): string => CarbonImmutable::instance($moment)->setTimezone($timezone)->locale('id')->translatedFormat($format);
    $priority = TicketPriority::from($ticket->priority);
    $sla = FieldPresenter::sla($ticket, $timezone);
    $badge = FieldPresenter::status($ticket);
    $phone = FieldPresenter::phoneLinks($customer['phone']);
    $checked = session('checked', []);
@endphp
<x-layouts.teknisi :title="'Tiket '.$ticket->code" :heading="'Tiket '.$ticket->code"
    :subheading="collect([$category, $branch])->filter()->implode(' · ')"
    :back="route('teknisi.index')" back-label="Kembali ke daftar tiket">

    <section class="isp-card isp-summary" aria-labelledby="judul-tiket">
        <div class="isp-summary__badges">
            <span @class(['isp-badge', 'isp-badge--'.$priority->tone() => $priority->tone()])>{{ $priority->label() }}</span>
            <span @class(['isp-badge', 'isp-badge--'.$badge['tone'] => $badge['tone']])><span class="isp-badge__dot"></span>{{ $badge['label'] }}</span>
            @if ($sla)
                <span @class(['isp-sla', 'isp-sla--urgent' => $sla['tone'] === 'urgent', 'isp-sla--late' => $sla['tone'] === 'late'])><x-isp.icon :name="$sla['icon']" />{{ $sla['label'] }}</span>
            @endif
        </div>
        <h2 class="isp-card__title" id="judul-tiket">{{ $ticket->subject }}</h2>
        <p class="isp-card__meta isp-num">
            Dibuat {{ $local($ticket->created_at, 'j M Y, H.i T') }}
            @if ($ticket->due_at) · Batas SLA {{ $local($ticket->due_at, 'j M, H.i T') }} @endif
        </p>
        @if ($ticket->description)
            <p class="mt-2 mb-0">{{ $ticket->description }}</p>
        @endif
        @can('helpdesk.update')
            <a class="isp-btn isp-btn--primary" href="{{ route('teknisi.reports.create', $ticket->code) }}"><x-isp.icon name="construction" />Isi tindakan lapangan</a>
        @endcan
    </section>

    <div class="isp-tabs" role="tablist" aria-label="Bagian tiket" data-isp-tabs hidden>
        <button class="isp-tab" type="button" role="tab" id="tab-info" aria-controls="info" aria-selected="true">Info &amp; Lokasi</button>
        <button class="isp-tab" type="button" role="tab" id="tab-percakapan" aria-controls="percakapan" aria-selected="false" tabindex="-1">Percakapan</button>
        <button class="isp-tab" type="button" role="tab" id="tab-perangkat" aria-controls="perangkat" aria-selected="false" tabindex="-1">Perangkat</button>
    </div>

    {{-- Info & Lokasi --}}
    <div class="isp-detail-cols" role="tabpanel" id="info" aria-labelledby="tab-info" tabindex="0">
        <section class="isp-card" aria-labelledby="nama-pelanggan">
            <div class="isp-person">
                <span class="isp-avatar" aria-hidden="true">{{ FieldPresenter::initials($customer['name']) }}</span>
                <div>
                    <h2 class="isp-card__title" id="nama-pelanggan">{{ $customer['name'] }}</h2>
                    <p class="isp-card__meta isp-num">{{ collect([$customer['code'], $customer['phone']])->filter()->implode(' · ') }}</p>
                </div>
                <span @class(['isp-badge', 'isp-badge--'.$customer['status']->tone() => $customer['status']->tone()])>{{ $customer['status']->label() }}</span>
            </div>
            @if ($phone)
                <div class="isp-actions">
                    <a class="isp-btn isp-btn--outline isp-btn--grow" href="tel:{{ $phone['tel'] }}"><x-isp.icon name="call" />Telepon</a>
                    <a class="isp-btn isp-btn--success isp-btn--grow" href="https://wa.me/{{ $phone['wa'] }}" target="_blank" rel="noopener"><x-isp.icon name="chat" />WhatsApp</a>
                </div>
            @else
                <p class="isp-help">Nomor telepon pelanggan belum diisi.</p>
            @endif
        </section>

        <section class="isp-card" aria-labelledby="judul-lokasi">
            <p class="isp-eyebrow" id="judul-lokasi">Lokasi pelanggan</p>
            <p class="mb-0 font-weight-bold">{{ $customer['address'] ?: 'Alamat belum diisi.' }}</p>

            @if ($odp)
                <div class="isp-odp">
                    <div class="isp-odp__row"><x-isp.icon name="hub" /><span><span class="isp-odp__code">{{ $odp['code'] }}</span>@if ($odp['name']) · {{ $odp['name'] }}@endif</span></div>
                    <div class="isp-odp__row"><x-isp.icon name="lan" /><span>
                        {{ $odp['own'] ? 'ODP pelanggan' : 'ODP terdekat yang masih punya port (pelanggan belum tersambung)' }}@if ($odp['distance'] !== null) · jarak ke rumah <span class="isp-num">{{ FieldTicketController::metres($odp['distance']) }}</span>@endif
                    </span></div>
                </div>
            @endif

            @if ($location)
                <figure class="isp-map">
                    <div class="isp-map__canvas" data-isp-field-map
                        data-tiles='@json($tiles)'
                        data-home='@json(['lat' => $location['latitude'], 'lng' => $location['longitude']])'
                        data-odp='@json($odp ? ['lat' => $odp['latitude'], 'lng' => $odp['longitude'], 'code' => $odp['code']] : null)'
                        role="img" aria-label="Peta lokasi pelanggan{{ $odp ? ' dan '.$odp['code'] : '' }}">
                        <p class="isp-map__fallback">Peta tampil setelah halaman selesai dimuat.</p>
                    </div>
                    <figcaption class="isp-map__caption isp-num">{{ number_format($location['latitude'], 5, ',', '') }}, {{ number_format($location['longitude'], 5, ',', '') }}</figcaption>
                </figure>

                <div class="isp-distance" data-isp-distance data-url="{{ route('teknisi.tickets.distance', $ticket->code) }}">
                    <button class="isp-btn isp-btn--outline w-100" type="button" data-busy-label="Membaca lokasi…"><x-isp.icon name="my_location" /><span>Hitung jarak dari posisi saya</span></button>
                    <p class="isp-distance__result" role="status" aria-live="polite"></p>
                </div>
                <a class="isp-btn isp-btn--primary w-100 mt-2" href="https://www.google.com/maps/search/?api=1&amp;query={{ $location['latitude'] }},{{ $location['longitude'] }}" target="_blank" rel="noopener"><x-isp.icon name="near_me" />Buka di aplikasi peta</a>
            @else
                <p class="isp-help">Lokasi pelanggan belum dipetakan. Minta Admin atau NOC mengisi koordinat di data pelanggan.</p>
            @endif
        </section>
    </div>

    {{-- Percakapan --}}
    <div role="tabpanel" id="percakapan" aria-labelledby="tab-percakapan" tabindex="0">
        <section class="isp-card" aria-labelledby="judul-percakapan">
            <div class="isp-head-row mb-3">
                <h2 class="isp-card__title mb-0" id="judul-percakapan">Percakapan</h2>
                <span class="isp-card__meta">{{ $replies->count() }} pesan</span>
            </div>
            @if ($replies->isEmpty())
                <p class="isp-help mt-0">Belum ada balasan.</p>
            @else
                <ol class="isp-thread">
                    @foreach ($replies as $reply)
                        <li @class(['isp-msg', 'isp-msg--internal' => $reply->is_internal])>
                            <div class="isp-msg__head">
                                <strong>{{ $reply->customer_id ? ($customer['name'] ?? 'Pelanggan') : ($authors[$reply->user_id] ?? 'Pengguna') }}</strong>
                                @if ($reply->customer_id)
                                    <span class="isp-badge isp-badge--info">Pelanggan</span>
                                @endif
                                @if ($reply->is_internal)
                                    <span class="isp-badge isp-badge--warning"><x-isp.icon name="lock" />Catatan internal</span>
                                @endif
                                <time datetime="{{ $reply->created_at->toAtomString() }}">{{ $local($reply->created_at, 'j M, H.i') }}</time>
                            </div>
                            <p>{!! nl2br(e($reply->message)) !!}</p>
                            @if ($reply->attachments->isNotEmpty())
                                <div class="isp-thread-photos">
                                    @foreach ($reply->attachments as $photo)
                                        <a href="{{ route('teknisi.tickets.photo', [$ticket->code, $photo->id]) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('teknisi.tickets.photo', [$ticket->code, $photo->id]) }}" alt="Foto bukti {{ $loop->iteration }} dari {{ $authors[$reply->user_id] ?? 'teknisi' }}" loading="lazy" width="72" height="72">
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
            @can('helpdesk.update')
                <a class="isp-btn isp-btn--outline w-100 mt-3" href="{{ route('teknisi.reports.create', $ticket->code) }}">Tulis laporan</a>
            @endcan
        </section>
    </div>

    {{-- Perangkat --}}
    <div class="isp-detail-cols" role="tabpanel" id="perangkat" aria-labelledby="tab-perangkat" tabindex="0">
        @forelse ($customer['services'] as $service)
            <section class="isp-card" aria-labelledby="layanan-{{ $service['id'] }}">
                <div class="isp-head-row">
                    <h2 class="isp-card__title mb-0" id="layanan-{{ $service['id'] }}">Layanan internet</h2>
                    <span @class(['isp-badge', 'isp-badge--'.$service['status']->tone() => $service['status']->tone()])>{{ $service['status']->label() }}</span>
                </div>
                <dl class="isp-grid2">
                    <div><dt>Paket</dt><dd>{{ $packages[$service['packageId']] ?? '–' }}</dd></div>
                    <div><dt>Kode layanan</dt><dd>{{ $service['code'] ?? '–' }}</dd></div>
                    <div><dt>Username PPPoE</dt><dd>{{ $service['username'] }}</dd></div>
                    <div><dt>Router</dt><dd>{{ $routers[$service['routerId']] ?? '–' }}</dd></div>
                    <div><dt>Profil router</dt><dd>{{ $profiles[$service['profileId']] ?? '–' }}</dd></div>
                    <div><dt>IP statis</dt><dd>{{ $service['staticIp'] ?: 'Tidak ada' }}</dd></div>
                </dl>
            </section>
        @empty
            <section class="isp-card"><p class="isp-help mt-0">Pelanggan belum punya layanan internet.</p></section>
        @endforelse

        @forelse ($onts as $ont)
            @php
                $live = $checked[$ont->id] ?? null;
                $online = $live['online'] ?? $ont->online;
                $lastInform = isset($live['lastInformAt']) ? CarbonImmutable::parse($live['lastInformAt']) : $ont->lastInformAt;
            @endphp
            <section class="isp-card" aria-labelledby="ont-{{ $ont->id }}">
                <div class="isp-head-row">
                    <h2 class="isp-card__title mb-0" id="ont-{{ $ont->id }}">ONT pelanggan</h2>
                    <span @class(['isp-badge', $online ? 'isp-badge--success' : 'isp-badge--danger'])><span class="isp-badge__dot"></span>{{ $online ? 'Online' : 'Offline' }}</span>
                </div>
                <dl class="isp-grid2">
                    <div><dt>Vendor</dt><dd>{{ $ont->vendor ?: '–' }}</dd></div>
                    <div><dt>Tipe</dt><dd>{{ $ont->productClass ?: '–' }}</dd></div>
                    <div><dt>Nomor seri</dt><dd>{{ $ont->serialNumber }}</dd></div>
                    <div><dt>Terakhir lapor ACS</dt><dd>{{ $lastInform ? $local($lastInform, 'j M, H.i T') : 'Belum pernah' }}</dd></div>
                </dl>
                <p class="isp-help">{{ $live ? 'Dibaca langsung dari GenieACS barusan.' : 'Dari sinkron terakhir. Tekan Cek status untuk membaca langsung.' }}</p>
                <div class="isp-actions">
                    @can('device.view')
                        <form class="isp-actions__form" method="POST" action="{{ route('teknisi.onts.status', [$ticket->code, $ont->id]) }}" data-isp-busy-form>
                            @csrf
                            <button class="isp-btn isp-btn--outline" type="submit" data-busy-label="Membaca…"><x-isp.icon name="sync" />Cek status</button>
                        </form>
                    @endcan
                    @can('device.ont.reboot')
                        <button class="isp-btn isp-btn--danger isp-btn--grow" type="button" data-isp-dialog-open="reboot-{{ $ont->id }}"><x-isp.icon name="restart_alt" />Reboot</button>
                    @endcan
                </div>
                @can('device.ont.reboot')
                    <dialog class="isp-dialog" id="reboot-{{ $ont->id }}" aria-labelledby="reboot-{{ $ont->id }}-title">
                        <form method="POST" action="{{ route('teknisi.onts.reboot', [$ticket->code, $ont->id]) }}" data-isp-busy-form>
                            @csrf
                            <h2 id="reboot-{{ $ont->id }}-title">Reboot ONT {{ $ont->serialNumber }}?</h2>
                            <p>Internet {{ $customer['name'] }} putus 1–3 menit selama ONT menyala ulang.</p>
                            <div class="isp-actions">
                                <button class="isp-btn isp-btn--outline" type="button" data-isp-dialog-close>Batal</button>
                                <button class="isp-btn isp-btn--danger" type="submit" data-busy-label="Mengirim…">Reboot</button>
                            </div>
                        </form>
                    </dialog>
                @endcan
            </section>
        @empty
            <section class="isp-card"><p class="isp-help mt-0">Belum ada ONT terdaftar untuk pelanggan ini.</p></section>
        @endforelse
    </div>
</x-layouts.teknisi>
