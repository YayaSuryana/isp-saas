<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\User;
use App\Shared\Tenancy\BranchContext;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An area belongs to one branch. Its parent must be in the same branch and
 * may not be the area itself or one of its descendants.
 */
class AreaRequest extends AdminFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizeCheckboxes(['is_active']);
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);

        $branchContext = app(BranchContext::class);

        if ($branchContext->has()) {
            $this->merge(['branch_id' => $branchContext->id()]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();

        return [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'parent_id' => ['nullable', 'integer', Rule::exists('areas', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Z0-9._-]+$/',
                Rule::unique('areas', 'code')->where('tenant_id', $tenantId)->ignore($this->currentArea()?->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $area = $this->currentArea();

            if ($area !== null && $area->branch_id !== $this->integer('branch_id') && $this->hasDependents($area)) {
                $validator->errors()->add('branch_id', 'Cabang tidak bisa diganti selama area ini masih punya sub-area atau pengguna.');

                return;
            }

            if (! $this->filled('parent_id')) {
                return;
            }

            $parent = Area::query()->find($this->integer('parent_id'));

            if ($parent === null) {
                $validator->errors()->add('parent_id', 'Area induk tidak ditemukan.');

                return;
            }

            if ($parent->branch_id !== $this->integer('branch_id')) {
                $validator->errors()->add('parent_id', 'Area induk harus berada di cabang yang sama.');

                return;
            }

            if ($area !== null && $this->isSelfOrDescendant($parent, $area)) {
                $validator->errors()->add('parent_id', 'Area induk tidak boleh area ini sendiri atau sub-areanya.');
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
            'code.unique' => 'Kode area sudah dipakai, termasuk oleh area yang sudah dihapus.',
            'code.regex' => 'Kode hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'branch_id' => 'Cabang',
            'parent_id' => 'Area induk',
            'name' => 'Nama area',
            'code' => 'Kode area',
            'description' => 'Keterangan',
        ];
    }

    private function hasDependents(Area $area): bool
    {
        return $area->children()->exists() || User::query()->where('area_id', $area->getKey())->exists();
    }

    private function currentArea(): ?Area
    {
        $area = $this->route('area');

        return $area instanceof Area ? $area : null;
    }

    /**
     * Walks up from the chosen parent; reaching the edited area means the
     * new parent sits inside its own subtree.
     */
    private function isSelfOrDescendant(Area $candidate, Area $area): bool
    {
        $visited = [];

        for ($node = $candidate; $node !== null; $node = $node->parent_id === null ? null : Area::query()->find($node->parent_id)) {
            if ($node->is($area) || isset($visited[$node->getKey()])) {
                return true;
            }

            $visited[$node->getKey()] = true;
        }

        return false;
    }
}
