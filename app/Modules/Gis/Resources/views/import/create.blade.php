@use('App\Modules\Gis\Services\AssetImport')
<x-layouts.admin title="Impor ODC dan ODP">
    <x-isp.page-header title="Impor ODC dan ODP" description="Koordinat aset dari berkas CSV. Kode yang sudah ada diperbarui, kode baru ditambahkan.">
        <x-slot:actions>
            <a href="{{ route('network-gis.index') }}" class="btn btn-outline-secondary"><x-isp.icon name="arrow_back" />Peta</a>
        </x-slot:actions>
    </x-isp.page-header>
    <x-isp.flash />

    @if (session('importErrors'))
        <div class="alert alert-danger isp-flash" role="alert">
            <p class="mb-2"><strong>{{ $errors->first('file') }}</strong></p>
            <ul class="mb-0 pl-3">
                @foreach (session('importErrors') as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-7 mb-4">
            <section class="isp-panel">
                <form method="POST" action="{{ route('network-gis.import.store') }}" enctype="multipart/form-data" class="isp-form" novalidate>
                    @csrf
                    <section class="isp-form__section" aria-labelledby="import-file">
                        <div class="isp-form__intro">
                            <h2 class="isp-form__legend" id="import-file">Berkas</h2>
                            <p>Impor ODC lebih dulu: setiap ODP menunjuk kode ODC-nya.</p>
                        </div>
                        <div class="isp-form__fields">
                            <x-isp.form.select name="kind" label="Jenis aset" :options="collect($kinds)->mapWithKeys(fn ($kind) => [$kind->value => $kind->label()])->all()" placeholder="Pilih jenis" required />
                            @php($fileError = session('importErrors') ? null : $errors->first('file'))
                            <div class="form-group">
                                <label for="field-file">Berkas CSV <span class="text-danger" aria-hidden="true">*</span></label>
                                <input type="file" id="field-file" name="file" accept=".csv,text/csv" @class(['form-control-file', 'is-invalid' => $fileError]) required aria-describedby="field-file-help{{ $fileError ? ' field-file-error' : '' }}">
                                <small class="form-text text-muted" id="field-file-help">Maksimal 2 MB dan {{ number_format(AssetImport::MAX_ROWS, 0, ',', '.') }} baris. Pemisah koma atau titik koma.</small>
                                @if ($fileError)
                                    <div class="invalid-feedback d-block" id="field-file-error">{{ $fileError }}</div>
                                @endif
                            </div>
                        </div>
                    </section>
                    <x-isp.form.actions :cancel="route('network-gis.index')" submit="Impor" />
                </form>
            </section>
        </div>

        <div class="col-lg-5 mb-4">
            <section class="isp-panel" aria-labelledby="import-format">
                <div class="isp-panel__head">
                    <h2 class="isp-panel__title" id="import-format">Format kolom</h2>
                </div>
                <div class="isp-panel__body">
                    @foreach ($kinds as $kind)
                        <h3 class="h6">{{ $kind->label() }}</h3>
                        <pre class="isp-csv-sample">{{ implode(',', $kind->columns()) }}
@foreach ($kind->sample() as $row){{ implode(',', $row) }}
@endforeach</pre>
                        <a href="{{ route('network-gis.import.template', $kind->value) }}" class="btn btn-sm btn-outline-secondary mb-4"><x-isp.icon name="download" />Unduh contoh {{ $kind->label() }}</a>
                    @endforeach
                    <ul class="small text-muted pl-3 mb-0">
                        <li>Baris pertama berisi nama kolom; urutan bebas.</li>
                        <li>Koordinat derajat desimal (WGS 84), mis. <span class="isp-num">-6.9147</span>. Dengan pemisah titik koma, koma desimal juga diterima.</li>
                        <li><span class="isp-num">total_ports</span> 1–{{ AssetImport::MAX_PORTS }}; untuk ODP tidak boleh kurang dari port yang sudah dipakai.</li>
                        <li>Satu baris salah membatalkan seluruh berkas.</li>
                    </ul>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
