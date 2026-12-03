<?php

namespace App\Modules\Customer\Http\Requests;

use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Customer\Models\Customer;
use App\Modules\Gis\Services\CustomerLocations;
use App\Modules\Gis\Services\OdpSearch;
use App\Shared\Tenancy\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Customer data. The area must belong to the chosen branch; a user tied to
 * a branch always creates customers in that branch.
 *
 * The "Lokasi & ODP" section (decision GIS-B) is on the form for users with
 * gis.view; its fields are read only when the form says it carried them
 * (location_section), so a form without the section leaves the location
 * as it is. A new ODP must be within the radius and have a free port;
 * keeping the current one is always allowed.
 */
class CustomerRequest extends FormRequest
{
    public const IDENTITY_TYPES = ['KTP' => 'KTP', 'SIM' => 'SIM', 'Paspor' => 'Paspor'];

    protected function prepareForValidation(): void
    {
        $branch = app(BranchContext::class);

        $this->merge([
            'phone' => $this->filled('phone') ? preg_replace('/[\s.-]+/', '', (string) $this->input('phone')) : null,
            'branch_id' => $branch->has() ? $branch->id() : $this->input('branch_id'),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::in(array_keys(app(LocationDirectory::class)->branches()))],
            'area_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'identity_type' => ['nullable', Rule::in(array_keys(self::IDENTITY_TYPES))],
            'identity_number' => ['nullable', 'required_with:identity_type', 'string', 'max:50'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'odp_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['branch_id', 'area_id'])) {
                return;
            }

            if (! app(LocationDirectory::class)->areaInBranch($this->integer('area_id'), $this->integer('branch_id'))) {
                $validator->errors()->add('area_id', 'Area harus berada di cabang yang dipilih.');
            }
        }, function (Validator $validator): void {
            $location = $this->location();

            if ($location === null || $location['odpId'] === null || $validator->errors()->hasAny(['latitude', 'longitude', 'odp_id'])) {
                return;
            }

            if ($location['latitude'] === null) {
                $validator->errors()->add('odp_id', 'Tentukan lokasi pemasangan sebelum memilih ODP.');

                return;
            }

            $customerId = $this->customerId();
            $current = $customerId === null ? null : app(CustomerLocations::class)->of($customerId);

            if ($current !== null && $current['odpId'] === $location['odpId']) {
                return;
            }

            $search = app(OdpSearch::class);

            if (! $search->isAvailable($location['odpId'], $location['latitude'], $location['longitude'], $customerId)) {
                $validator->errors()->add('odp_id', "ODP ini sudah penuh atau lebih dari {$search->radius()} m dari lokasi. Pilih ODP lain dari daftar.");
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.required' => 'Pilih cabang.',
            'branch_id.in' => 'Cabang tidak ditemukan atau tidak aktif.',
            'area_id.required' => 'Pilih area.',
            'name.required' => 'Nama pelanggan wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'phone.regex' => 'Nomor telepon harus nomor seluler Indonesia, mis. 081234567890.',
            'email.email' => 'Format email tidak valid.',
            'address.max' => 'Alamat maksimal 2000 karakter.',
            'identity_type.in' => 'Jenis identitas tidak valid.',
            'identity_number.required_with' => 'Nomor identitas wajib diisi bila jenisnya dipilih.',
            'identity_number.max' => 'Nomor identitas maksimal 50 karakter.',
            'latitude.required_with' => 'Isi latitude dan longitude, atau kosongkan keduanya.',
            'latitude.numeric' => 'Latitude harus angka desimal, mis. -6.9147.',
            'latitude.between' => 'Latitude harus di antara -90 dan 90.',
            'longitude.required_with' => 'Isi latitude dan longitude, atau kosongkan keduanya.',
            'longitude.numeric' => 'Longitude harus angka desimal, mis. 107.6098.',
            'longitude.between' => 'Longitude harus di antara -180 dan 180.',
            'odp_id.integer' => 'Pilih ODP dari daftar.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function customerAttributes(): array
    {
        $data = collect($this->validated())->except(['latitude', 'longitude', 'odp_id'])->all();
        $data['branch_id'] = (int) $data['branch_id'];
        $data['area_id'] = (int) $data['area_id'];

        return $data;
    }

    /**
     * The submitted location, or null when the form had no location section.
     * Latitude null means "no location" (the row is removed).
     *
     * @return array{latitude: ?float, longitude: ?float, odpId: ?int}|null
     */
    public function location(): ?array
    {
        if (! $this->boolean('location_section') || ! $this->user()?->can('gis.view')) {
            return null;
        }

        $filled = $this->filled('latitude') && $this->filled('longitude');

        return [
            'latitude' => $filled ? (float) $this->input('latitude') : null,
            'longitude' => $filled ? (float) $this->input('longitude') : null,
            'odpId' => $this->filled('odp_id') ? $this->integer('odp_id') : null,
        ];
    }

    private function customerId(): ?int
    {
        $customer = $this->route('customer');

        return $customer instanceof Customer ? $customer->id : null;
    }
}
