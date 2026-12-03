@use('App\Modules\Customer\Http\Requests\CustomerRequest')
@php($editing = $customer->exists)
<x-layouts.admin :title="$editing ? 'Ubah pelanggan' : 'Tambah pelanggan'">
    @isset($gis)
        @push('head')
            @vite('resources/js/gis.js')
        @endpush
    @endisset
    <x-isp.page-header :title="$editing ? 'Ubah pelanggan' : 'Tambah pelanggan'" :description="$editing ? $customer->name.' · '.$customer->code : 'Kode pelanggan dibuat otomatis. Layanan PPPoE ditambahkan setelah data tersimpan.'" />
    <x-isp.flash />

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <section class="isp-form__section" aria-labelledby="section-identitas">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-identitas">Identitas</h2>
                    <p>Nama dan dokumen identitas pelanggan. Data pribadi dilindungi UU PDP.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.input name="name" label="Nama lengkap" :value="$customer->name" required maxlength="255" />
                    <div class="form-row">
                        <div class="col-md-4"><x-isp.form.select name="identity_type" label="Jenis identitas" :options="CustomerRequest::IDENTITY_TYPES" :value="$customer->identity_type" placeholder="Tidak ada" /></div>
                        <div class="col-md-8"><x-isp.form.input name="identity_number" label="Nomor identitas" :value="$customer->identity_number" maxlength="50" /></div>
                    </div>
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-kontak">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-kontak">Kontak dan alamat</h2>
                    <p>Nomor seluler dipakai untuk notifikasi tagihan dan gangguan.</p>
                </div>
                <div class="isp-form__fields">
                    <div class="form-row">
                        <div class="col-md-6"><x-isp.form.input name="phone" type="tel" label="Telepon seluler" :value="$customer->phone" placeholder="081234567890" /></div>
                        <div class="col-md-6"><x-isp.form.input name="email" type="email" label="Email" :value="$customer->email" maxlength="255" /></div>
                    </div>
                    <x-isp.form.textarea name="address" label="Alamat pemasangan" :value="$customer->address" rows="2" />
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-wilayah">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-wilayah">Wilayah</h2>
                    <p>Cabang dan area layanan. Area disaring sesuai cabang.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.select name="branch_id" label="Cabang" :options="$branches" :value="$customer->branch_id" :placeholder="count($branches) === 1 ? null : 'Pilih cabang'" required />
                    <x-isp.form.select name="area_id" label="Area" :value="$customer->area_id" placeholder="Pilih area" required data-isp-filter-by="field-branch_id">
                        @foreach ($areas as $area)
                            <option value="{{ $area['id'] }}" data-parent="{{ $area['branchId'] }}" @selected((string) old('area_id', $customer->area_id) === (string) $area['id'])>{{ $area['name'] }}</option>
                        @endforeach
                    </x-isp.form.select>
                </div>
            </section>

            @isset($gis)
                <section class="isp-form__section" aria-labelledby="section-lokasi">
                    <div class="isp-form__intro">
                        <h2 class="isp-form__legend" id="section-lokasi">Lokasi &amp; ODP</h2>
                        <p>Titik pemasangan dan ODP yang menyambungkan pelanggan. Klik peta untuk memilih titik; ODP terdekat dengan port kosong muncul di bawahnya.</p>
                    </div>
                    <div class="isp-form__fields">
                        <input type="hidden" name="location_section" value="1">
                        <div class="isp-map isp-map--picker" data-gis-picker
                            data-nearest-url="{{ route('network-gis.nearest') }}"
                            @if ($editing) data-customer="{{ $customer->id }}" @endif
                            data-tiles='@json(config('gis.tiles'))'
                            data-extent='@json($gis['extent'])'
                            data-center='@json(config('gis.default_center'))'
                            data-zoom="{{ config('gis.default_zoom') }}"
                            data-results='@json(array_map(fn ($result) => $result->toArray(), $gis['results'] ?? []))'
                            role="application" aria-label="Peta untuk memilih titik pemasangan">
                            <noscript><p class="isp-map__fallback">Peta memerlukan JavaScript. Isi koordinat di bawah lalu simpan.</p></noscript>
                        </div>
                        <div class="form-row">
                            <div class="col-sm-6"><x-isp.form.input name="latitude" label="Latitude" :value="$gis['latitude']" inputmode="decimal" placeholder="-6.9147" class="isp-num" /></div>
                            <div class="col-sm-6"><x-isp.form.input name="longitude" label="Longitude" :value="$gis['longitude']" inputmode="decimal" placeholder="107.6098" class="isp-num" /></div>
                        </div>
                        <div class="isp-picker-actions">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-gis-search><x-isp.icon name="search" />Cari ODP terdekat</button>
                            @if ($gis['latitude'] !== null)
                                <button type="button" class="btn btn-sm btn-link text-danger" data-gis-clear>Hapus lokasi</button>
                            @endif
                        </div>
                        <fieldset class="isp-nearest-result" aria-describedby="odp-help">
                            <legend class="isp-nearest-result__legend">ODP</legend>
                            <p class="small text-muted" id="odp-help">Dipilih otomatis yang terdekat; ganti bila perlu.</p>
                            <div data-gis-nearest-result aria-live="polite">
                                @if ($gis['results'] !== null)
                                    @include('gis::partials.nearest', ['results' => $gis['results'], 'radius' => $gis['radius'], 'selectable' => true, 'selected' => $gis['selected'], 'current' => $gis['current']])
                                @else
                                    <p class="isp-nearest__empty">Klik peta atau isi koordinat untuk melihat ODP terdekat.</p>
                                @endif
                            </div>
                            @error('odp_id')
                                <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                            @enderror
                        </fieldset>
                    </div>
                </section>
            @endisset

            <x-isp.form.actions :cancel="$editing ? route('customers.show', $customer) : route('customers.index')" :submit="$editing ? 'Simpan perubahan' : 'Simpan pelanggan'" />
        </form>
    </section>
</x-layouts.admin>
