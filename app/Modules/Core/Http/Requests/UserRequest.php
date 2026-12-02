<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\RoleAssignment;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Create and update a user of the active tenant. Roles are limited to the
 * ones the signed-in user may give (RoleAssignment).
 */
class UserRequest extends AdminFormRequest
{
    protected function prepareForValidation(): void
    {
        $branchContext = app(BranchContext::class);

        if ($branchContext->has()) {
            $this->merge(['branch_id' => $branchContext->id()]);
        }

        $this->merge(['roles' => array_map('intval', (array) $this->input('roles', []))]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $target = $this->targetUser();
        $assignableIds = app(RoleAssignment::class)->assignableBy($this->user())->modelKeys();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target?->getKey())],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'area_id' => ['nullable', 'integer', Rule::exists('areas', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'password' => [$target === null ? 'required' : 'nullable', 'string', 'confirmed', Password::min(8)],
            'roles' => $target === null ? ['required', 'array', 'min:1'] : ['array'],
            'roles.*' => ['integer', Rule::in($assignableIds)],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('area_id') || ! $this->filled('area_id')) {
                return;
            }

            if (! $this->filled('branch_id')) {
                $validator->errors()->add('area_id', 'Pilih cabang sebelum memilih area.');

                return;
            }

            $area = Area::query()->find($this->integer('area_id'));

            if ($area === null || $area->branch_id !== $this->integer('branch_id')) {
                $validator->errors()->add('area_id', 'Area harus berada di cabang yang dipilih.');
            }
        }];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'roles.required' => 'Pilih minimal satu peran.',
            'roles.min' => 'Pilih minimal satu peran.',
            'roles.*.in' => 'Anda tidak boleh memberi peran itu.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'email' => 'Email',
            'phone' => 'Telepon',
            'address' => 'Alamat',
            'branch_id' => 'Cabang',
            'area_id' => 'Area',
            'password' => 'Password',
            'roles' => 'Peran',
        ];
    }

    /**
     * @return list<int>
     */
    public function roleIds(): array
    {
        return $this->validated('roles', []);
    }

    /**
     * @return array<string, mixed>
     */
    public function userAttributes(): array
    {
        $attributes = $this->safe()->except(['roles', 'password', 'password_confirmation']);

        if ($this->filled('password')) {
            $attributes['password'] = $this->validated('password');
        }

        return $attributes;
    }

    private function targetUser(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
