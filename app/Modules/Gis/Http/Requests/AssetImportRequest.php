<?php

namespace App\Modules\Gis\Http\Requests;

use App\Modules\Gis\Services\AssetKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssetImportRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(AssetKind::class)],
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kind.required' => 'Pilih jenis aset.',
            'kind.enum' => 'Pilih jenis aset.',
            'file.required' => 'Pilih berkas CSV.',
            'file.file' => 'Unggahan gagal. Coba lagi.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
            'file.mimes' => 'Berkas harus CSV (.csv).',
        ];
    }
}
