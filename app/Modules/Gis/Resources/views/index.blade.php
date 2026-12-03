@php
    $number = fn (int $value): string => number_format($value, 0, ',', '.');
@endphp
<x-layouts.admin title="Network GIS">
    @push('head')
        @vite('resources/js/gis.js')
    @endpush

    <x-isp.page-header title="Network GIS" description="Peta ODC, ODP, dan pelanggan. Cari ODP dengan port kosong terdekat dari lokasi calon pelanggan.">
        @can('gis.create')
            <x-slot:actions>
                <a href="{{ route('network-gis.import.create') }}" class="btn btn-outline-secondary"><x-isp.icon name="upload" />Impor CSV</a>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    <x-isp.flash />

    <div class="row">
        <div class="col-md-4 mb-4">
            <x-isp.stat-card label="ODC" icon="hub" :value="$number($stats['odcs'])" />
        </div>
        <div class="col-md-4 mb-4">
            <x-isp.stat-card label="ODP" icon="lan" :value="$number($stats['odps'])" :hint="$stats['fullOdps'] > 0 ? $number($stats['fullOdps']).' penuh' : 'Tidak ada yang penuh'" />
        </div>
        <div class="col-md-4 mb-4">
            <x-isp.stat-card label="Port ODP kosong" icon="cable" tone="success" :value="$number($stats['freePorts'])" />
        </div>
    </div>

    <div class="row">
        <div class="col-xl-8 mb-4">
            <section class="isp-panel" aria-labelledby="gis-map-title">
                <div class="isp-panel__head">
                    <div>
                        <h2 class="isp-panel__title" id="gis-map-title">Peta jaringan</h2>
                        <p class="isp-panel__description">Klik penanda untuk detail. Klik peta untuk mengisi lokasi calon pelanggan.</p>
                    </div>
                    <ul class="isp-map-legend" aria-label="Keterangan penanda">
                        <li><span class="isp-map-marker isp-map-marker--odc" aria-hidden="true"></span>ODC</li>
                        <li><span class="isp-map-marker isp-map-marker--odp" aria-hidden="true"></span>ODP</li>
                        <li><span class="isp-map-marker isp-map-marker--odp is-full" aria-hidden="true"></span>ODP penuh</li>
                        <li><span class="isp-map-marker isp-map-marker--customer" aria-hidden="true"></span>Pelanggan</li>
                    </ul>
                </div>
                <div class="isp-map" id="gis-map"
                    data-gis-map
                    data-features-url="{{ route('network-gis.features') }}"
                    data-nearest-url="{{ route('network-gis.nearest') }}"
                    @can('customer.view') data-customer-url="{{ route('customers.show', ['customer' => '__ID__']) }}" @endcan
                    data-tiles='@json(config('gis.tiles'))'
                    data-extent='@json($extent)'
                    data-center='@json(config('gis.default_center'))'
                    data-zoom="{{ config('gis.default_zoom') }}">
                    <noscript><p class="isp-map__fallback">Peta memerlukan JavaScript. Pencarian ODP terdekat di samping tetap bisa dipakai.</p></noscript>
                </div>
                <p class="isp-map__notice" data-gis-truncated hidden>Penanda di area ini terlalu banyak; sebagian tidak ditampilkan. Perbesar peta.</p>
            </section>
        </div>

        <div class="col-xl-4 mb-4">
            <section class="isp-panel" aria-labelledby="gis-nearest-title">
                <div class="isp-panel__head">
                    <div>
                        <h2 class="isp-panel__title" id="gis-nearest-title">Cek calon pelanggan</h2>
                        <p class="isp-panel__description">ODP terdekat dengan port kosong dari lokasi pemasangan.</p>
                    </div>
                </div>
                <form method="GET" action="{{ route('network-gis.index') }}" class="isp-panel__body" data-gis-nearest-form novalidate>
                    <div class="form-row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="gis-lat">Latitude</label>
                                <input type="text" inputmode="decimal" id="gis-lat" name="lat" value="{{ $lat }}" placeholder="-6.9147" @class(['form-control', 'isp-num', 'is-invalid' => $pointErrors?->has('lat')]) required>
                                @if ($pointErrors?->has('lat'))
                                    <div class="invalid-feedback">{{ $pointErrors->first('lat') }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="gis-lng">Longitude</label>
                                <input type="text" inputmode="decimal" id="gis-lng" name="lng" value="{{ $lng }}" placeholder="107.6098" @class(['form-control', 'isp-num', 'is-invalid' => $pointErrors?->has('lng')]) required>
                                @if ($pointErrors?->has('lng'))
                                    <div class="invalid-feedback">{{ $pointErrors->first('lng') }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><x-isp.icon name="search" />Cari ODP terdekat</button>
                    <div class="isp-nearest-result" data-gis-nearest-result aria-live="polite">
                        @if ($results !== null)
                            @include('gis::partials.nearest', ['results' => $results, 'radius' => $radius])
                        @endif
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-layouts.admin>
