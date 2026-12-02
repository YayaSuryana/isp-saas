@php($editing = $router->exists)
<x-layouts.admin :title="$editing ? 'Ubah router' : 'Tambah router'">
    <x-isp.page-header :title="$editing ? 'Ubah router' : 'Tambah router'" :description="$editing ? $router->name.' · '.$router->ip_address : 'Router MikroTik dengan API aktif. Router baru langsung didaftarkan ke RADIUS.'" />
    <x-isp.flash />

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('services.routers.update', $router) : route('services.routers.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <section class="isp-form__section" aria-labelledby="section-lokasi">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-lokasi">Identitas dan lokasi</h2>
                    <p>Layanan pelanggan hanya bisa memakai router di cabangnya sendiri.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.input name="name" label="Nama router" :value="$router->name" required maxlength="255" placeholder="RTR-BDG-02" />
                    <x-isp.form.select name="branch_id" label="Cabang" :options="$branches" :value="$router->branch_id" :placeholder="count($branches) === 1 ? null : 'Pilih cabang'" required />
                    <x-isp.form.select name="area_id" label="Area" :value="$router->area_id" placeholder="Pilih area" required data-isp-filter-by="field-branch_id">
                        @foreach ($areas as $area)
                            <option value="{{ $area['id'] }}" data-parent="{{ $area['branchId'] }}" @selected((string) old('area_id', $router->area_id) === (string) $area['id'])>{{ $area['name'] }}</option>
                        @endforeach
                    </x-isp.form.select>
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-api">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-api">Akses API</h2>
                    <p>IP ini juga dipakai RADIUS untuk mengenali router, jadi harus unik. Password API disimpan terenkripsi.</p>
                </div>
                <div class="isp-form__fields">
                    <div class="form-row">
                        <div class="col-md-8"><x-isp.form.input name="ip_address" label="Alamat IP" :value="$router->ip_address" required placeholder="10.20.1.1" /></div>
                        <div class="col-md-4"><x-isp.form.input name="api_port" type="number" label="Port API" :value="$router->api_port" min="1" max="65535" help="Bawaan 8728." /></div>
                    </div>
                    <div class="form-row">
                        <div class="col-md-6"><x-isp.form.input name="api_user" label="User API" :value="$router->api_user" required maxlength="100" autocomplete="off" /></div>
                        <div class="col-md-6">
                            <x-isp.form.input name="api_password" type="password" :label="$editing ? 'Password API baru' : 'Password API'" :required="! $editing" autocomplete="new-password"
                                :help="$editing ? 'Kosongkan bila tidak diganti.' : null" />
                        </div>
                    </div>
                </div>
            </section>

            <x-isp.form.actions :cancel="$editing ? route('services.routers.show', $router) : route('services.index')" :submit="$editing ? 'Simpan perubahan' : 'Simpan router'" />
        </form>
    </section>
</x-layouts.admin>
