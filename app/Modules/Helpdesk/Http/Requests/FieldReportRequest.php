<?php

namespace App\Modules\Helpdesk\Http\Requests;

use App\Modules\Helpdesk\Services\FieldStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Field form (S4.7). Photos are compressed on the phone (longest side
 * 1600 px, JPEG) before upload; the limits here hold either way.
 */
class FieldReportRequest extends FormRequest
{
    public const MAX_PHOTOS = 4;

    public const MAX_PHOTO_KB = 3072;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'submission_key' => ['required', 'uuid'],
            'field_status' => ['required', Rule::enum(FieldStatus::class)],
            'note' => ['required', 'string', 'min:15', 'max:5000'],
            'is_internal' => ['boolean'],
            'photos' => ['array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.self::MAX_PHOTO_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'submission_key.*' => 'Formulir kedaluwarsa. Muat ulang halaman lalu kirim lagi.',
            'field_status.required' => 'Pilih status lapangan.',
            'field_status.*' => 'Pilih status lapangan yang tersedia.',
            'note.required' => 'Tulis laporan penanganan.',
            'note.min' => 'Laporan minimal 15 karakter.',
            'note.max' => 'Laporan paling banyak 5.000 karakter.',
            'photos.max' => 'Paling banyak '.self::MAX_PHOTOS.' foto sekali simpan.',
            'photos.*.mimes' => 'Foto harus JPG, PNG, atau WebP.',
            'photos.*.mimetypes' => 'Foto harus JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran foto paling besar 3 MB.',
            'photos.*.file' => 'Foto gagal terunggah. Coba lagi.',
        ];
    }
}
