@use('App\Modules\Core\Http\Requests\SettingRequest')
@php($editing = $setting->exists)
<x-layouts.admin :title="$editing ? 'Ubah parameter' : 'Tambah parameter'">
    <x-isp.page-header :title="$editing ? 'Ubah parameter' : 'Tambah parameter'" :description="$editing ? $setting->group.'.'.$setting->key : null" />
    @include('core::settings._nav')

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('settings.values.update', $setting) : route('settings.values.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="form-row">
                <div class="col-md-6"><x-isp.form.input name="group" label="Grup" :value="$setting->group" required maxlength="100" help="Huruf kecil, mis. billing." /></div>
                <div class="col-md-6"><x-isp.form.input name="key" label="Kunci" :value="$setting->key" required maxlength="100" help="Huruf kecil, mis. due_day." /></div>
            </div>
            <x-isp.form.select name="type" label="Tipe" :options="SettingRequest::TYPES" :value="$setting->type" required />
            <x-isp.form.textarea name="value" label="Nilai" :value="$setting->value" rows="4"
                help="Teks bebas, bilangan bulat, 1 untuk Ya dan 0 untuk Tidak, atau JSON. Diperiksa sesuai tipe." />
            <x-isp.form.checkbox name="is_public" label="Publik" :checked="$setting->is_public" />

            <x-isp.form.actions :cancel="route('settings.values.index')" :submit="$editing ? 'Simpan perubahan' : 'Buat parameter'" />
        </form>
    </section>
</x-layouts.admin>
