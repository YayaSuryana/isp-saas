<?php

namespace App\Modules\Device\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * New SSID and Wi-Fi password for an ONT (WifiSettings limits: SSID 1–32
 * characters, WPA2 password 8–63). The password is never flashed back.
 */
class WifiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ssid' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:8', 'max:63', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ssid.required' => 'SSID wajib diisi.',
            'ssid.max' => 'SSID paling banyak 32 karakter.',
            'password.required' => 'Password Wi-Fi wajib diisi.',
            'password.min' => 'Password Wi-Fi minimal 8 karakter.',
            'password.max' => 'Password Wi-Fi paling banyak 63 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }
}
