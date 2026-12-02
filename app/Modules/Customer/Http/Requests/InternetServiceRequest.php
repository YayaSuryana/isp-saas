<?php

namespace App\Modules\Customer\Http\Requests;

use App\Modules\Billing\Services\PackageDirectory;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\InternetService;
use App\Modules\Network\Services\RouterDirectory;
use App\Modules\Wallet\Services\VoucherCredentials;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * PPPoE service of a customer. The router must be in the customer's branch
 * and the profile on that router. Usernames are unique across all tenants
 * (docs/schema.md decision 6) and may not look like voucher usernames (Q2).
 */
class InternetServiceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['username' => mb_strtolower(trim((string) $this->input('username')))]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $service = $this->route('internetService');
        $serviceId = $service instanceof InternetService ? $service->id : null;

        return [
            'router_id' => ['required', 'integer'],
            'profile_id' => ['required', 'integer'],
            'billing_package_id' => ['required', 'integer'],
            'username' => [
                'required', 'string', 'min:3', 'max:64', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('internet_services', 'username')->ignore($serviceId),
            ],
            'password' => [$serviceId === null ? 'required' : 'nullable', 'regex:/^[A-Za-z0-9]{6,32}$/'],
            'static_ip' => [
                'nullable', 'ipv4',
                Rule::unique('internet_services', 'static_ip')->where('tenant_id', app(TenantContext::class)->id())->ignore($serviceId),
            ],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $customer = $this->route('customer');
            $routers = app(RouterDirectory::class);

            if (VoucherCredentials::isVoucherUsername((string) $this->input('username'))) {
                $validator->errors()->add('username', 'Username berpola voucher (v + 7 karakter) disediakan untuk voucher hotspot.');
            }

            if (! $validator->errors()->has('router_id') && $customer instanceof Customer
                && ! $routers->routerInBranch($this->integer('router_id'), $customer->branch_id)) {
                $validator->errors()->add('router_id', 'Router harus berada di cabang pelanggan.');
            } elseif (! $validator->errors()->hasAny(['router_id', 'profile_id'])
                && ! $routers->profileOnRouter($this->integer('profile_id'), $this->integer('router_id'))) {
                $validator->errors()->add('profile_id', 'Profil harus ada di router yang dipilih.');
            }

            if (! $validator->errors()->has('billing_package_id') && ! app(PackageDirectory::class)->exists($this->integer('billing_package_id'))) {
                $validator->errors()->add('billing_package_id', 'Paket tidak ditemukan.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'router_id.required' => 'Pilih router.',
            'profile_id.required' => 'Pilih profil PPP.',
            'billing_package_id.required' => 'Pilih paket.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 64 karakter.',
            'username.regex' => 'Username hanya huruf kecil, angka, titik, garis bawah, dan tanda hubung.',
            'username.unique' => 'Username sudah dipakai layanan lain.',
            'password.required' => 'Password wajib diisi.',
            'password.regex' => 'Password 6 sampai 32 huruf atau angka.',
            'static_ip.ipv4' => 'IP statis harus alamat IPv4.',
            'static_ip.unique' => 'IP statis sudah dipakai layanan lain di ISP ini.',
        ];
    }

    /**
     * @return array{router_id: int, profile_id: int, billing_package_id: int, username: string, password: string, static_ip: ?string}
     */
    public function serviceAttributes(): array
    {
        $data = $this->validated();

        return [
            'router_id' => (int) $data['router_id'],
            'profile_id' => (int) $data['profile_id'],
            'billing_package_id' => (int) $data['billing_package_id'],
            'username' => $data['username'],
            'password' => (string) ($data['password'] ?? ''),
            'static_ip' => $data['static_ip'] ?? null,
        ];
    }
}
