<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Modules\Reporting\Services\ExportFormat;
use App\Modules\Reporting\Services\ExportType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ExportType::class)],
            'format' => ['required', Rule::enum(ExportFormat::class)],
            'period' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'status' => ['nullable', Rule::in(['unpaid', 'overdue', 'paid', 'cancelled'])],
            'q' => ['nullable', 'string', 'max:100'],
            'branch' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Pilih data yang diekspor.',
            'type.enum' => 'Pilih data yang diekspor.',
            'format.required' => 'Pilih format berkas.',
            'format.enum' => 'Pilih format berkas.',
            'period.regex' => 'Periode harus berformat TTTT-BB.',
            'status.in' => 'Status tidak dikenal.',
        ];
    }
}
