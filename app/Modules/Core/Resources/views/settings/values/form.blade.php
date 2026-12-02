@use('App\Modules\Core\Http\Requests\SettingRequest')
@php($editing = $setting->exists)
<x-layouts.admin :title="$editing ? 'Ubah parameter' : 'Tambah parameter'">
    <x-isp.page-header :title="$editing ? 'Ubah parameter' : 'Tambah parameter'" :description="$editing ? $setting->group.'.'.$setting->key : 'Nilai konfigurasi baru untuk ISP ini.'" />
    @include('core::settings._nav')

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('settings.values.update', $setting) : route('settings.values.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <section class="isp-form__section" aria-labelledby="section-kunci">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-kunci">Kunci</h2>
                    <p>Huruf kecil, angka, titik, garis bawah, atau tanda hubung. Kunci unik di dalam grupnya.</p>
                </div>
                <div class="isp-form__fields">
                    <div class="form-row">
                        <div class="col-md-6"><x-isp.form.input name="group" label="Grup" :value="$setting->group" required maxlength="100" help="Mis. billing." /></div>
                        <div class="col-md-6"><x-isp.form.input name="key" label="Kunci" :value="$setting->key" required maxlength="100" help="Mis. due_day." /></div>
                    </div>
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-nilai">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-nilai">Nilai</h2>
                    <p>Nilai diperiksa sesuai tipe sebelum disimpan.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.select name="type" label="Tipe" :options="SettingRequest::TYPES" :value="$setting->type" required />
                    <x-isp.form.textarea name="value" label="Nilai" :value="$setting->value" rows="4"
                        help="Teks bebas, bilangan bulat, 1 untuk Ya dan 0 untuk Tidak, atau JSON." />
                    <x-isp.form.checkbox name="is_public" label="Publik" :checked="$setting->is_public" />
                </div>
            </section>

            <x-isp.form.actions :cancel="route('settings.values.index')" :submit="$editing ? 'Simpan perubahan' : 'Buat parameter'" />
        </form>
    </section>
</x-layouts.admin>
