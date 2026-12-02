<?php

namespace App\Modules\Helpdesk\Http\Requests;

use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Core\Services\LocationDirectory;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A mass outage. Times are entered in the tenant's time zone.
 */
class GamasRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'area_id' => ['required', 'integer', Rule::in(array_column(app(LocationDirectory::class)->areas(), 'id'))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'start_time' => ['required', 'date_format:Y-m-d\TH:i'],
            'estimated_resolve_time' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:start_time'],
            'notify' => ['boolean'],
        ];
    }

    /**
     * @return array{area_id: int, title: string, description: ?string, start_time: CarbonImmutable, estimated_resolve_time: ?CarbonImmutable}
     */
    public function gamas(): array
    {
        $timezone = BillingSettings::forTenant((int) app(TenantContext::class)->id())->timezone;
        $time = fn (?string $value): ?CarbonImmutable => $value === null ? null : CarbonImmutable::createFromFormat('Y-m-d\TH:i', $value, $timezone)->utc();

        return [
            'area_id' => $this->integer('area_id'),
            'title' => (string) $this->string('title'),
            'description' => $this->input('description'),
            'start_time' => $time($this->input('start_time')),
            'estimated_resolve_time' => $time($this->input('estimated_resolve_time')),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'area_id.required' => 'Pilih area terdampak.',
            'area_id.in' => 'Area tidak ditemukan atau tidak aktif.',
            'title.required' => 'Judul gangguan wajib diisi.',
            'start_time.required' => 'Waktu mulai wajib diisi.',
            'start_time.date_format' => 'Waktu mulai tidak valid.',
            'estimated_resolve_time.date_format' => 'Perkiraan pulih tidak valid.',
            'estimated_resolve_time.after' => 'Perkiraan pulih harus setelah waktu mulai.',
        ];
    }
}
