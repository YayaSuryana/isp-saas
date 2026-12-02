<?php

namespace App\Modules\Customer\Http\Requests;

use App\Modules\Core\Services\LocationDirectory;
use App\Shared\Tenancy\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Customer data. The area must belong to the chosen branch; a user tied to
 * a branch always creates customers in that branch.
 */
class CustomerRequest extends FormRequest
{
    public const IDENTITY_TYPES = ['KTP' => 'KTP', 'SIM' => 'SIM', 'Paspor' => 'Paspor'];

    protected function prepareForValidation(): void
    {
        $branch = app(BranchContext::class);

        $this->merge([
            'phone' => $this->filled('phone') ? preg_replace('/[\s.-]+/', '', (string) $this->input('phone')) : null,
            'branch_id' => $branch->has() ? $branch->id() : $this->input('branch_id'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::in(array_keys(app(LocationDirectory::class)->branches()))],
            'area_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'identity_type' => ['nullable', Rule::in(array_keys(self::IDENTITY_TYPES))],
            'identity_number' => ['nullable', 'required_with:identity_type', 'string', 'max:50'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['branch_id', 'area_id'])) {
                return;
            }

            if (! app(LocationDirectory::class)->areaInBranch($this->integer('area_id'), $this->integer('branch_id'))) {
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
            'area_id.required' => 'Pilih area.',
            'name.required' => 'Nama pelanggan wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'phone.regex' => 'Nomor telepon harus nomor seluler Indonesia, mis. 081234567890.',
            'email.email' => 'Format email tidak valid.',
            'address.max' => 'Alamat maksimal 2000 karakter.',
            'identity_type.in' => 'Jenis identitas tidak valid.',
            'identity_number.required_with' => 'Nomor identitas wajib diisi bila jenisnya dipilih.',
            'identity_number.max' => 'Nomor identitas maksimal 50 karakter.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function customerAttributes(): array
    {
        $data = $this->validated();
        $data['branch_id'] = (int) $data['branch_id'];
        $data['area_id'] = (int) $data['area_id'];

        return $data;
    }
}
