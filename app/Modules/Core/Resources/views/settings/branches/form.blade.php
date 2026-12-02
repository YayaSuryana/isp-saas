@php($editing = $branch->exists)
<x-layouts.admin :title="$editing ? 'Ubah cabang' : 'Tambah cabang'">
    <x-isp.page-header :title="$editing ? 'Ubah cabang' : 'Tambah cabang'" :description="$editing ? $branch->name : null" />
    @include('core::settings._nav')

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('settings.branches.update', $branch) : route('settings.branches.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="form-row">
                <div class="col-md-8"><x-isp.form.input name="name" label="Nama cabang" :value="$branch->name" required maxlength="255" /></div>
                <div class="col-md-4"><x-isp.form.input name="code" label="Kode cabang" :value="$branch->code" required maxlength="50" help="Unik di ISP ini, mis. BDG-01." /></div>
            </div>
            <x-isp.form.textarea name="address" label="Alamat" :value="$branch->address" />
            <x-isp.form.input name="city" label="Kota" :value="$branch->city" maxlength="100" />
            <div class="form-row">
                <div class="col-md-6"><x-isp.form.input name="phone" type="tel" label="Telepon" :value="$branch->phone" maxlength="20" /></div>
                <div class="col-md-6"><x-isp.form.input name="email" type="email" label="Email" :value="$branch->email" maxlength="255" /></div>
            </div>
            <x-isp.form.checkbox name="is_main" label="Cabang utama" :checked="$branch->is_main" help="Hanya satu cabang utama. Menandai cabang ini melepas tanda dari cabang lain." />
            <x-isp.form.checkbox name="is_active" label="Cabang aktif" :checked="$branch->is_active" />

            <x-isp.form.actions :cancel="route('settings.branches.index')" :submit="$editing ? 'Simpan perubahan' : 'Buat cabang'" />
        </form>
    </section>
</x-layouts.admin>
