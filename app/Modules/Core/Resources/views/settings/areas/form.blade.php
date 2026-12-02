@php($editing = $area->exists)
<x-layouts.admin :title="$editing ? 'Ubah area' : 'Tambah area'">
    <x-isp.page-header :title="$editing ? 'Ubah area' : 'Tambah area'" :description="$editing ? $area->name.' · '.$area->code : 'Wilayah layanan baru di salah satu cabang.'" />
    @include('core::settings._nav')

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('settings.areas.update', $area) : route('settings.areas.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            @if ($branches->isEmpty())
                <div class="alert alert-warning" role="alert">Belum ada cabang. Buat cabang dulu sebelum menambah area.</div>
            @endif

            <section class="isp-form__section" aria-labelledby="section-posisi">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-posisi">Posisi</h2>
                    <p>Area induk harus berada di cabang yang sama.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.select name="branch_id" label="Cabang" :options="$branches->pluck('name', 'id')->all()" :value="$area->branch_id"
                        :placeholder="$branches->count() === 1 ? null : 'Pilih cabang'" required />

                    <x-isp.form.select name="parent_id" label="Area induk" :value="$area->parent_id" placeholder="Tanpa induk (area utama)" data-isp-filter-by="field-branch_id">
                        @foreach ($parentRows as ['area' => $parent, 'depth' => $depth])
                            <option value="{{ $parent->id }}" data-branch="{{ $parent->branch_id }}" @selected((string) old('parent_id', $area->parent_id) === (string) $parent->id)>{{ str_repeat('— ', $depth) }}{{ $parent->name }} ({{ $parent->branch?->name }})</option>
                        @endforeach
                    </x-isp.form.select>
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-identitas">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-identitas">Identitas</h2>
                    <p>Nama dan kode area. Kode unik di ISP ini, termasuk area yang sudah dihapus.</p>
                </div>
                <div class="isp-form__fields">
                    <div class="form-row">
                        <div class="col-md-8"><x-isp.form.input name="name" label="Nama area" :value="$area->name" required maxlength="255" /></div>
                        <div class="col-md-4"><x-isp.form.input name="code" label="Kode area" :value="$area->code" required maxlength="50" help="Unik di ISP ini." /></div>
                    </div>
                    <x-isp.form.textarea name="description" label="Keterangan" :value="$area->description" rows="2" />
                    <x-isp.form.checkbox name="is_active" label="Area aktif" :checked="$area->is_active" />
                </div>
            </section>

            <x-isp.form.actions :cancel="route('settings.areas.index')" :submit="$editing ? 'Simpan perubahan' : 'Buat area'" />
        </form>
    </section>
</x-layouts.admin>
