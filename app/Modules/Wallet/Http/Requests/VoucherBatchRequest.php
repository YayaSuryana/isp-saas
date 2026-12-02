<?php

namespace App\Modules\Wallet\Http\Requests;

use App\Modules\Wallet\Services\VoucherBatchService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoucherBatchRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'hotspot_profile_id' => ['required', 'integer', Rule::exists('hotspot_profiles', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'qty' => ['required', 'integer', 'min:1', 'max:'.VoucherBatchService::MAX_QTY],
            'request_id' => ['required', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hotspot_profile_id.required' => 'Pilih profil voucher.',
            'hotspot_profile_id.exists' => 'Profil voucher tidak ditemukan.',
            'qty.required' => 'Jumlah voucher wajib diisi.',
            'qty.integer' => 'Jumlah voucher harus bilangan bulat.',
            'qty.min' => 'Jumlah voucher paling sedikit 1.',
            'qty.max' => 'Jumlah voucher paling banyak '.VoucherBatchService::MAX_QTY.'.',
            'request_id.required' => 'Formulir kedaluwarsa. Muat ulang halaman.',
            'request_id.uuid' => 'Formulir kedaluwarsa. Muat ulang halaman.',
        ];
    }
}
