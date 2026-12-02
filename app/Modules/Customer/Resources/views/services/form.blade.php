@php
    $editing = $service->exists;
    $rupiah = fn (string $amount) => 'Rp'.number_format((float) $amount, 0, ',', '.');
@endphp
<x-layouts.admin :title="$editing ? 'Ubah layanan' : 'Tambah layanan'">
    <x-isp.page-header :title="$editing ? 'Ubah layanan '.$service->code : 'Tambah layanan PPPoE'" :description="$customer->name.' · '.$customer->code" />
    <x-isp.flash />

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('customers.services.update', [$customer, $service]) : route('customers.services.store', $customer) }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            @if ($routers === [])
                <div class="alert alert-warning" role="alert">Belum ada router di cabang pelanggan ini. Tambahkan router lebih dulu.</div>
            @endif

            <section class="isp-form__section" aria-labelledby="section-paket">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-paket">Paket dan jaringan</h2>
                    <p>Router di cabang pelanggan; profil PPP mengikuti router yang dipilih.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.select name="billing_package_id" label="Paket" :value="$service->billing_package_id" placeholder="Pilih paket" required>
                        @foreach ($packages as $package)
                            <option value="{{ $package['id'] }}" @selected((string) old('billing_package_id', $service->billing_package_id) === (string) $package['id'])>{{ $package['name'] }} · {{ $rupiah($package['price']) }}/bulan</option>
                        @endforeach
                    </x-isp.form.select>
                    <div class="form-row">
                        <div class="col-md-6">
                            <x-isp.form.select name="router_id" label="Router" :options="collect($routers)->pluck('name', 'id')->all()" :value="$service->router_id" :placeholder="count($routers) === 1 ? null : 'Pilih router'" required />
                        </div>
                        <div class="col-md-6">
                            <x-isp.form.select name="profile_id" label="Profil PPP" :value="$service->profile_id" placeholder="Pilih profil" required data-isp-filter-by="field-router_id">
                                @foreach ($profiles as $profile)
                                    <option value="{{ $profile['id'] }}" data-parent="{{ $profile['routerId'] }}" @selected((string) old('profile_id', $service->profile_id) === (string) $profile['id'])>{{ $profile['name'] }}{{ $profile['rateLimit'] ? ' · '.$profile['rateLimit'] : '' }}</option>
                                @endforeach
                            </x-isp.form.select>
                        </div>
                    </div>
                    <x-isp.form.input name="static_ip" label="IP statis" :value="$service->static_ip" placeholder="Kosongkan bila memakai pool" help="Opsional. Dikirim ke router sebagai Framed-IP-Address." />
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-login">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-login">Login PPPoE</h2>
                    <p>Username unik di seluruh platform. Username berpola voucher (v + 7 karakter) tidak bisa dipakai.</p>
                </div>
                <div class="isp-form__fields">
                    <div class="form-row">
                        <div class="col-md-6">
                            <x-isp.form.input name="username" label="Username" :value="$service->username ?? $suggestedUsername" required maxlength="64" autocomplete="off" :help="$editing ? null : 'Usulan otomatis; boleh diganti.'" />
                        </div>
                        <div class="col-md-6">
                            <x-isp.form.input name="password" type="text" :label="$editing ? 'Password baru' : 'Password'" :value="$editing ? null : $suggestedPassword" :required="! $editing" maxlength="32" autocomplete="off"
                                :help="$editing ? 'Kosongkan bila tidak diganti.' : '6 sampai 32 huruf atau angka. Usulan acak; boleh diganti.'" />
                        </div>
                    </div>
                </div>
            </section>

            <x-isp.form.actions :cancel="route('customers.show', $customer)" :submit="$editing ? 'Simpan perubahan' : 'Simpan layanan'" />
        </form>
    </section>
</x-layouts.admin>
