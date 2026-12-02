<?php

namespace App\Modules\Network\Http\Requests;

use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Network\Models\Router;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A MikroTik router. The IP address is unique across all tenants: FreeRADIUS
 * recognises a client (nas) by its source address (decision NET-B).
 */
class RouterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $branch = app(BranchContext::class);

        $this->merge([
            'branch_id' => $branch->has() ? $branch->id() : $this->input('branch_id'),
            'api_port' => $this->filled('api_port') ? $this->input('api_port') : 8728,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $router = $this->route('router');
        $routerId = $router instanceof Router ? $router->id : null;

        return [
            'branch_id' => ['required', 'integer', Rule::in(array_keys(app(LocationDirectory::class)->branches()))],
            'area_id' => ['required', 'integer'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('routers', 'name')->where('tenant_id', app(TenantContext::class)->id())->whereNull('deleted_at')->ignore($routerId),
            ],
            'ip_address' => ['required', 'ipv4', Rule::unique('routers', 'ip_address')->whereNull('deleted_at')->ignore($routerId)],
            'api_port' => ['required', 'integer', 'between:1,65535'],
            'api_user' => ['required', 'string', 'max:100'],
            'api_password' => [$routerId === null ? 'required' : 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $validator->errors()->hasAny(['branch_id', 'area_id'])
                && ! app(LocationDirectory::class)->areaInBranch($this->integer('area_id'), $this->integer('branch_id'))) {
                $validator->errors()->add('area_id', 'Area harus berada di cabang yang dipilih.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.required' => 'Pilih cabang.',
            'branch_id.in' => 'Cabang tidak ditemukan atau tidak aktif.',
            'area_id.required' => 'Pilih area lokasi router.',
            'name.required' => 'Nama router wajib diisi.',
            'name.unique' => 'Nama router sudah dipakai di ISP ini.',
            'ip_address.required' => 'Alamat IP wajib diisi.',
            'ip_address.ipv4' => 'Alamat IP harus IPv4.',
            'ip_address.unique' => 'Alamat IP sudah dipakai router lain (RADIUS mengenali router dari IP-nya).',
            'api_port.between' => 'Port API antara 1 dan 65535.',
            'api_port.integer' => 'Port API harus angka.',
            'api_user.required' => 'User API wajib diisi.',
            'api_password.required' => 'Password API wajib diisi.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function routerAttributes(): array
    {
        $data = $this->validated();

        return [
            'branch_id' => (int) $data['branch_id'],
            'area_id' => (int) $data['area_id'],
            'name' => $data['name'],
            'ip_address' => $data['ip_address'],
            'api_port' => (int) $data['api_port'],
            'api_user' => $data['api_user'],
            'api_password' => (string) ($data['api_password'] ?? ''),
        ];
    }
}
