<?php

namespace App\Modules\Helpdesk\Http\Requests;

use App\Modules\Core\Services\UserDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Helpdesk\Services\TicketPriority;
use App\Modules\Helpdesk\Services\TicketService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A new ticket. The customer must be visible to the user (branch scope);
 * the technician must be an active Teknisi of the customer's branch.
 */
class TicketRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer'],
            'category_id' => ['required', 'integer', Rule::in(array_keys(app(TicketService::class)->categories()))],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'assigned_to' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('customer_id')) {
                return;
            }

            $location = app(CustomerDirectory::class)->locationOf($this->integer('customer_id'));

            if ($location === null) {
                $validator->errors()->add('customer_id', 'Pelanggan tidak ditemukan.');

                return;
            }

            if ($this->filled('assigned_to') && ! array_key_exists($this->integer('assigned_to'), app(UserDirectory::class)->technicians($location['branchId']))) {
                $validator->errors()->add('assigned_to', 'Pilih teknisi aktif di cabang pelanggan.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pilih pelanggan.',
            'category_id.required' => 'Pilih kategori.',
            'category_id.in' => 'Kategori tidak ditemukan.',
            'priority.required' => 'Pilih prioritas.',
            'priority.enum' => 'Prioritas tidak dikenal.',
            'subject.required' => 'Subjek wajib diisi.',
            'subject.max' => 'Subjek paling banyak 255 karakter.',
            'description.max' => 'Deskripsi paling banyak 5.000 karakter.',
        ];
    }
}
