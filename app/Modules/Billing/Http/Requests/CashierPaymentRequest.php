<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Services\PaymentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cashier modal (admin-kasir.png). The amount is what the customer hands
 * over, whole rupiah; dots as thousand separators are accepted ("329.000").
 */
class CashierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $amount = (string) $this->input('amount');

        $this->merge([
            'amount' => preg_match('/^\d{1,3}(\.\d{3})+$/', trim($amount)) === 1 ? str_replace('.', '', trim($amount)) : trim($amount),
            'reference_number' => trim((string) $this->input('reference_number')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'regex:/^\d{1,13}$/', 'not_in:0'],
            'cash_account_id' => ['required', 'integer'],
            'reference_number' => ['required', 'string', 'max:100', Rule::unique('payments', 'reference_number')
                ->where('tenant_id', $this->user()->tenant_id)->where('gateway', PaymentService::MANUAL)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'send_receipt' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal yang diterima wajib diisi.',
            'amount.regex' => 'Nominal berupa rupiah bulat, mis. 329000 atau 329.000.',
            'amount.not_in' => 'Nominal harus lebih dari nol.',
            'cash_account_id.required' => 'Pilih metode pembayaran.',
            'reference_number.required' => 'Nomor referensi wajib diisi.',
            'reference_number.max' => 'Nomor referensi paling banyak 100 karakter.',
            'reference_number.unique' => 'Nomor referensi ini sudah dipakai pembayaran lain.',
            'notes.max' => 'Catatan paling banyak 1000 karakter.',
        ];
    }
}
