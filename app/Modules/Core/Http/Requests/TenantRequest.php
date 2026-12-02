<?php

namespace App\Modules\Core\Http\Requests;

use Illuminate\Validation\Rules\Password;

/**
 * Create and update a tenant. Creating also creates the tenant's first
 * admin account (decision K7, S2.5).
 */
class TenantRequest extends AdminFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizeCheckboxes(['is_active']);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'plan' => ['required', 'string', 'max:50'],
            'max_customers' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'max_routers' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'is_active' => ['boolean'],
            'expired_at' => ['nullable', 'date'],
        ];

        if ($this->isMethod('post')) {
            $rules += [
                'admin_name' => ['required', 'string', 'max:255'],
                'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'admin_password' => ['required', 'string', 'confirmed', Password::min(8)],
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama ISP',
            'domain' => 'Domain',
            'owner_name' => 'Nama pemilik',
            'owner_email' => 'Email pemilik',
            'owner_phone' => 'Telepon pemilik',
            'address' => 'Alamat',
            'city' => 'Kota',
            'province' => 'Provinsi',
            'postal_code' => 'Kode pos',
            'plan' => 'Plan',
            'max_customers' => 'Maksimal pelanggan',
            'max_routers' => 'Maksimal router',
            'is_active' => 'Status aktif',
            'expired_at' => 'Berlaku sampai',
            'admin_name' => 'Nama admin',
            'admin_email' => 'Email admin',
            'admin_password' => 'Password admin',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function tenantAttributes(): array
    {
        return $this->safe()->except(['admin_name', 'admin_email', 'admin_password', 'admin_password_confirmation']);
    }
}
