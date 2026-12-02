@use('App\Modules\Core\Rbac\RoleAssignment')
@php($editing = $user->exists)
<x-layouts.admin :title="$editing ? 'Ubah pengguna' : 'Tambah pengguna'">
    <x-isp.page-header :title="$editing ? 'Ubah pengguna' : 'Tambah pengguna'" :description="$editing ? $user->email : null" />
    @include('core::settings._nav')

    <section class="isp-panel">
        <form method="POST" action="{{ $editing ? route('settings.users.update', $user) : route('settings.users.store') }}" class="isp-form" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <fieldset class="isp-form__section">
                <legend class="isp-form__legend">Akun</legend>
                <x-isp.form.input name="name" label="Nama" :value="$user->name" required maxlength="255" />
                <div class="form-row">
                    <div class="col-md-6"><x-isp.form.input name="email" type="email" label="Email" :value="$user->email" required maxlength="255" autocomplete="off" /></div>
                    <div class="col-md-6"><x-isp.form.input name="phone" type="tel" label="Telepon" :value="$user->phone" maxlength="20" /></div>
                </div>
                <x-isp.form.textarea name="address" label="Alamat" :value="$user->address" rows="2" />
                <div class="form-row">
                    <div class="col-md-6">
                        <x-isp.form.input name="password" type="password" :label="$editing ? 'Password baru' : 'Password'" :required="! $editing"
                            autocomplete="new-password" :help="$editing ? 'Kosongkan bila tidak diganti. Minimal 8 karakter.' : 'Minimal 8 karakter.'" />
                    </div>
                    <div class="col-md-6"><x-isp.form.input name="password_confirmation" type="password" label="Ulangi password" :required="! $editing" autocomplete="new-password" /></div>
                </div>
            </fieldset>

            <fieldset class="isp-form__section">
                <legend class="isp-form__legend">Cakupan</legend>
                @if ($branchLocked)
                    <p class="text-muted">Pengguna baru ikut cabang Anda: {{ $branches->first()?->name }}.</p>
                @else
                    <x-isp.form.select name="branch_id" label="Cabang" :options="$branches->pluck('name', 'id')->all()" :value="$user->branch_id"
                        placeholder="Semua cabang" help="Pengguna dengan cabang hanya melihat data cabang itu." />
                @endif
                <x-isp.form.select name="area_id" label="Area" :value="$user->area_id" placeholder="Tanpa area" data-isp-filter-by="field-branch_id">
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" data-branch="{{ $area->branch_id }}" @selected((string) old('area_id', $user->area_id) === (string) $area->id)>{{ $area->name }} ({{ $area->branch?->name }})</option>
                    @endforeach
                </x-isp.form.select>
            </fieldset>

            <fieldset class="isp-form__section">
                <legend class="isp-form__legend">Peran</legend>
                @if ($assignableRoles->isEmpty())
                    <p class="text-muted">Tidak ada peran yang bisa Anda berikan.</p>
                @endif
                @foreach ($assignableRoles as $role)
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="role-{{ $role->id }}" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, $selectedRoleIds, true))>
                        <label class="custom-control-label" for="role-{{ $role->id }}">{{ RoleAssignment::label($role) }}</label>
                    </div>
                @endforeach
                @foreach ($lockedRoles as $role)
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="role-locked-{{ $role->id }}" checked disabled aria-describedby="roles-locked-help">
                        <label class="custom-control-label" for="role-locked-{{ $role->id }}">{{ RoleAssignment::label($role) }}</label>
                    </div>
                @endforeach
                @if ($lockedRoles->isNotEmpty())
                    <small class="form-text text-muted" id="roles-locked-help">Peran yang terkunci memuat izin yang tidak Anda miliki, jadi tetap seperti sekarang.</small>
                @endif
                @error('roles')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                @error('roles.*')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </fieldset>

            <x-isp.form.actions :cancel="route('settings.users.index')" :submit="$editing ? 'Simpan perubahan' : 'Buat pengguna'" />
        </form>
    </section>
</x-layouts.admin>
