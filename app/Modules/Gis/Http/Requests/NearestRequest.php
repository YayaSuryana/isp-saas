<?php

namespace App\Modules\Gis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A point to search from. "customer" leaves that customer's own port out
 * of the count, "selectable" renders the list as choices for the customer
 * form, with "selected" checked.
 */
class NearestRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'customer' => ['nullable', 'integer'],
            'selectable' => ['nullable', 'boolean'],
            'selected' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lat.required' => 'Isi latitude.',
            'lat.numeric' => 'Latitude harus angka desimal, mis. -6.9147.',
            'lat.between' => 'Latitude harus di antara -90 dan 90.',
            'lng.required' => 'Isi longitude.',
            'lng.numeric' => 'Longitude harus angka desimal, mis. 107.6098.',
            'lng.between' => 'Longitude harus di antara -180 dan 180.',
        ];
    }
}
