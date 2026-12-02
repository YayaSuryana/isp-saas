@php($editing = $tenant->exists)
<x-layouts.admin :title="$editing ? 'Ubah tenant' : 'Tambah tenant'">
    <x-isp.page-header :title="$editing ? 'Ubah tenant' : 'Tambah tenant'" :description="$editing ? $tenant->name : 'ISP baru beserta akun admin pertamanya.'" />
    @include('core::settings._nav')

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('settings.tenants.update', $tenant) : route('settings.tenants.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <section class="isp-form__section" aria-labelledby="section-identitas-isp">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-identitas-isp">Identitas ISP</h2>
                    <p>Nama dan kontak pemilik ISP.</p>
                </div>
                <div class="isp-form__fields">
                <x-isp.form.input name="name" label="Nama ISP" :value="$tenant->name" required maxlength="255" />
                <x-isp.form.input name="domain" label="Domain" :value="$tenant->domain" maxlength="255" />
                <div class="form-row">
                    <div class="col-md-6"><x-isp.form.input name="owner_name" label="Nama pemilik" :value="$tenant->owner_name" maxlength="255" /></div>
                    <div class="col-md-6"><x-isp.form.input name="owner_email" type="email" label="Email pemilik" :value="$tenant->owner_email" maxlength="255" /></div>
                </div>
                <x-isp.form.input name="owner_phone" type="tel" label="Telepon pemilik" :value="$tenant->owner_phone" maxlength="20" />
                <x-isp.form.textarea name="address" label="Alamat" :value="$tenant->address" />
                <div class="form-row">
                    <div class="col-md-5"><x-isp.form.input name="city" label="Kota" :value="$tenant->city" maxlength="100" /></div>
                    <div class="col-md-5"><x-isp.form.input name="province" label="Provinsi" :value="$tenant->province" maxlength="100" /></div>
                    <div class="col-md-2"><x-isp.form.input name="postal_code" label="Kode pos" :value="$tenant->postal_code" maxlength="10" inputmode="numeric" /></div>
                </div>
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-plan-dan-batas">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-plan-dan-batas">Plan dan batas</h2>
                    <p>Batas ini ditegakkan aplikasi saat pelanggan atau router baru dibuat.</p>
                </div>
                <div class="isp-form__fields">
                <x-isp.form.input name="plan" label="Plan" :value="$tenant->plan" required maxlength="50" />
                <div class="form-row">
                    <div class="col-md-6"><x-isp.form.input name="max_customers" type="number" label="Maksimal pelanggan" :value="$tenant->max_customers" required min="0" help="Pelanggan baru ditolak setelah batas ini tercapai." /></div>
                    <div class="col-md-6"><x-isp.form.input name="max_routers" type="number" label="Maksimal router" :value="$tenant->max_routers" required min="0" help="Router baru ditolak setelah batas ini tercapai." /></div>
                </div>
                <x-isp.form.input name="expired_at" type="date" label="Berlaku sampai" :value="$tenant->expired_at?->format('Y-m-d')" help="Kosongkan bila tanpa batas waktu. Setelah lewat, pengguna tenant ini tidak bisa masuk." />
                <x-isp.form.checkbox name="is_active" label="Tenant aktif" :checked="$tenant->is_active" help="Tenant nonaktif tidak bisa masuk ke panel. Layanan pelanggannya tetap berjalan." />
                </div>
            </section>

            @unless ($editing)
                <section class="isp-form__section" aria-labelledby="section-admin-pertama">
                    <div class="isp-form__intro">
                        <h2 class="isp-form__legend" id="section-admin-pertama">Admin pertama</h2>
                        <p>Akun ini mendapat peran Admin Cabang tanpa cabang, jadi bisa mengelola seluruh ISP.</p>
                    </div>
                    <div class="isp-form__fields">
                    <x-isp.form.input name="admin_name" label="Nama admin" required maxlength="255" />
                    <x-isp.form.input name="admin_email" type="email" label="Email admin" required maxlength="255" autocomplete="off" />
                    <div class="form-row">
                        <div class="col-md-6"><x-isp.form.input name="admin_password" type="password" label="Password admin" required autocomplete="new-password" help="Minimal 8 karakter." /></div>
                        <div class="col-md-6"><x-isp.form.input name="admin_password_confirmation" type="password" label="Ulangi password" required autocomplete="new-password" /></div>
                    </div>
                    </div>
                </section>
            @endunless

            <x-isp.form.actions :cancel="route('settings.tenants.index')" :submit="$editing ? 'Simpan perubahan' : 'Buat tenant'" />
        </form>
    </section>
</x-layouts.admin>
