<?php

namespace App\Modules\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for admin forms: Indonesian messages for the rules these forms use.
 * Access is checked by route middleware (permission: and can:), before
 * validation runs.
 */
abstract class AdminFormRequest extends FormRequest
{
    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'email' => 'Format :attribute tidak valid.',
            'max' => ['string' => ':attribute maksimal :max karakter.', 'numeric' => ':attribute maksimal :max.', 'array' => ':attribute maksimal :max pilihan.'],
            'min' => ['string' => ':attribute minimal :min karakter.', 'numeric' => ':attribute minimal :min.', 'array' => ':attribute minimal :min pilihan.'],
            'integer' => ':attribute harus berupa bilangan bulat.',
            'boolean' => ':attribute harus ya atau tidak.',
            'date' => ':attribute harus berupa tanggal.',
            'unique' => ':attribute sudah dipakai.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'in' => ':attribute yang dipilih tidak valid.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'regex' => 'Format :attribute tidak valid.',
            'json' => ':attribute harus berupa JSON yang valid.',
            'array' => ':attribute tidak valid.',
            'required_array_keys' => ':attribute tidak lengkap.',
        ];
    }

    /**
     * Unchecked checkboxes are not sent; treat them as false.
     *
     * @param  list<string>  $fields
     */
    protected function normalizeCheckboxes(array $fields): void
    {
        $this->merge(collect($fields)->mapWithKeys(fn (string $field): array => [$field => $this->boolean($field)])->all());
    }
}
