<?php

namespace App\Modules\Helpdesk\Http\Requests;

use App\Modules\Core\Services\UserDirectory;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Services\GamasService;
use App\Modules\Helpdesk\Services\TicketPriority;
use App\Modules\Helpdesk\Services\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Status, priority, technician, and the GAMAS of the customer's area.
 */
class TicketUpdateRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Ticket $ticket */
        $ticket = $this->route('ticket');

        return [
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'assigned_to' => ['nullable', 'integer', Rule::in(array_keys(app(UserDirectory::class)->technicians($ticket->branch_id)))],
            'gamas_id' => ['nullable', 'integer', Rule::in([...array_keys(app(GamasService::class)->activeForCustomer($ticket->customer_id)), $ticket->gamas_id])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.enum' => 'Status tidak dikenal.',
            'priority.enum' => 'Prioritas tidak dikenal.',
            'assigned_to.in' => 'Pilih teknisi aktif di cabang tiket.',
            'gamas_id.in' => 'Pilih GAMAS yang masih berlangsung di area pelanggan.',
        ];
    }
}
