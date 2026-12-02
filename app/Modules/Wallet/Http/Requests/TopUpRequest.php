<?php

namespace App\Modules\Wallet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Top-up recorded by an officer (docs/rbac.md: resellers do not top up
 * themselves). token is generated with the form, so a double submit is
 * applied once (idempotency key "topup:{token}").
 */
class TopUpRequest extends FormRequest
{
    public const METHODS = ['tunai' => 'Setoran tunai', 'transfer' => 'Transfer bank'];

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'regex:/^\d{1,13}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'method' => ['required', 'in:'.implode(',', array_keys(self::METHODS))],
            'note' => ['nullable', 'string', 'max:255'],
            'token' => ['required', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal top-up wajib diisi.',
            'amount.regex' => 'Nominal berupa angka, paling banyak dua desimal, tanpa titik ribuan. Contoh: 500000.',
            'amount.not_regex' => 'Nominal harus lebih dari nol.',
            'method.required' => 'Pilih cara setoran.',
            'method.in' => 'Cara setoran tidak valid.',
            'note.max' => 'Catatan maksimal 255 karakter.',
            'token.required' => 'Formulir kedaluwarsa. Muat ulang halaman.',
            'token.uuid' => 'Formulir kedaluwarsa. Muat ulang halaman.',
        ];
    }

    public function description(): string
    {
        $note = trim((string) $this->validated('note'));

        return self::METHODS[$this->validated('method')].($note === '' ? '' : ' · '.$note);
    }
}
