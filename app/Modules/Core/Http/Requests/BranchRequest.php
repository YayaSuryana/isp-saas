<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Models\Branch;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Validation\Rule;

class BranchRequest extends AdminFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizeCheckboxes(['is_active', 'is_main']);
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);
    }

    /**
     * Codes stay unique against soft-deleted branches too, like the
     * database index (tenant_id, code).
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $branch = $this->route('branch');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Z0-9._-]+$/',
                Rule::unique('branches', 'code')
                    ->where('tenant_id', app(TenantContext::class)->id())
                    ->ignore($branch instanceof Branch ? $branch->getKey() : null),
            ],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['boolean'],
            'is_main' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'code.unique' => 'Kode cabang sudah dipakai, termasuk oleh cabang yang sudah dihapus.',
            'code.regex' => 'Kode hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama cabang',
            'code' => 'Kode cabang',
            'address' => 'Alamat',
            'city' => 'Kota',
            'phone' => 'Telepon',
            'email' => 'Email',
        ];
    }
}
