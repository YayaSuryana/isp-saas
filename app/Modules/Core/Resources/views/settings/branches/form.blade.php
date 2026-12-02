@php($editing = $branch->exists)
<x-layouts.admin :title="$editing ? 'Ubah cabang' : 'Tambah cabang'">
    <x-isp.page-header :title="$editing ? 'Ubah cabang' : 'Tambah cabang'" :description="$editing ? $branch->name.' · '.$branch->code : 'Kantor cabang baru di ISP ini.'" />
    @include('core::settings._nav')

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('settings.branches.update', $branch) : route('settings.branches.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <section class="isp-form__section" aria-labelledby="section-identitas">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-identitas">Identitas</h2>
                    <p>Nama dan kode yang dipakai di seluruh panel.</p>
                </div>
                <div class="isp-form__fields">
                    <div class="form-row">
                        <div class="col-md-8"><x-isp.form.input name="name" label="Nama cabang" :value="$branch->name" required maxlength="255" /></div>
                        <div class="col-md-4"><x-isp.form.input name="code" label="Kode cabang" :value="$branch->code" required maxlength="50" help="Unik di ISP ini, mis. BDG-01." /></div>
                    </div>
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-kontak">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-kontak">Alamat dan kontak</h2>
                    <p>Boleh dikosongkan.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.textarea name="address" label="Alamat" :value="$branch->address" rows="2" />
                    <x-isp.form.input name="city" label="Kota" :value="$branch->city" maxlength="100" />
                    <div class="form-row">
                        <div class="col-md-6"><x-isp.form.input name="phone" type="tel" label="Telepon" :value="$branch->phone" maxlength="20" /></div>
                        <div class="col-md-6"><x-isp.form.input name="email" type="email" label="Email" :value="$branch->email" maxlength="255" /></div>
                    </div>
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-status">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-status">Status</h2>
                    <p>Hanya satu cabang utama per ISP.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.checkbox name="is_main" label="Cabang utama" :checked="$branch->is_main" help="Menandai cabang ini melepas tanda dari cabang lain." />
                    <x-isp.form.checkbox name="is_active" label="Cabang aktif" :checked="$branch->is_active" />
                </div>
            </section>

            <x-isp.form.actions :cancel="route('settings.branches.index')" :submit="$editing ? 'Simpan perubahan' : 'Buat cabang'" />
        </form>
    </section>
</x-layouts.admin>
