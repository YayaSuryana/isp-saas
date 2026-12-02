<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Models\Setting;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Validation\Rule;

/**
 * A key-value setting of the active tenant (decision K5, S2.5). The value
 * is checked against its type.
 */
class SettingRequest extends AdminFormRequest
{
    public const TYPES = [
        'string' => 'Teks',
        'integer' => 'Bilangan bulat',
        'boolean' => 'Ya/Tidak',
        'json' => 'JSON',
    ];

    protected function prepareForValidation(): void
    {
        $this->normalizeCheckboxes(['is_public']);
        $this->merge([
            'group' => mb_strtolower(trim((string) $this->input('group'))),
            'key' => mb_strtolower(trim((string) $this->input('key'))),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $setting = $this->route('setting');

        return [
            'group' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_.-]+$/'],
            'key' => [
                'required', 'string', 'max:100', 'regex:/^[a-z0-9_.-]+$/',
                Rule::unique('settings', 'key')
                    ->where('tenant_id', app(TenantContext::class)->id())
                    ->where('group', $this->input('group'))
                    ->ignore($setting instanceof Setting ? $setting->getKey() : null),
            ],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'value' => $this->valueRules(),
            'is_public' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'key.unique' => 'Kunci ini sudah ada di grup yang sama.',
            'group.regex' => 'Grup hanya boleh berisi huruf kecil, angka, titik, garis bawah, dan tanda hubung.',
            'key.regex' => 'Kunci hanya boleh berisi huruf kecil, angka, titik, garis bawah, dan tanda hubung.',
            'value.in' => 'Nilai harus Ya atau Tidak.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'group' => 'Grup',
            'key' => 'Kunci',
            'type' => 'Tipe',
            'value' => 'Nilai',
        ];
    }

    /**
     * @return list<string>
     */
    private function valueRules(): array
    {
        return match ($this->input('type')) {
            'integer' => ['required', 'integer'],
            'boolean' => ['required', 'in:0,1'],
            'json' => ['required', 'json'],
            default => ['nullable', 'string', 'max:65535'],
        };
    }
}
