<?php

namespace App\Modules\Helpdesk\Http\Controllers\Field;

use App\Modules\Device\Services\CustomerOnts;
use App\Modules\Helpdesk\Services\FieldTickets;
use App\Shared\Integrations\IntegrationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * ONT actions from a ticket (S4.7): live status check and reboot through
 * the AcsDriver, both in the audit trail (Device\Services\CustomerOnts).
 * Only the ONTs of the ticket's customer can be reached.
 */
class FieldDeviceController
{
    public function __construct(
        private FieldTickets $fieldTickets,
        private CustomerOnts $onts,
    ) {}

    public function status(Request $request, string $code, int $ont): RedirectResponse
    {
        $ticket = $this->fieldTickets->find($request->user(), $code);

        try {
            $result = $this->onts->checkStatus($ticket->customer_id, $ont);
        } catch (IntegrationException $exception) {
            return $this->back($ticket->code)->withErrors(['ont' => 'Status ONT tidak terbaca: '.$exception->getMessage()]);
        }

        return $this->back($ticket->code)->with('status', "{$result->serialNumber}: ".($result->online ? 'online' : 'offline').'.')->with('checked', [$result->id => [
            'online' => $result->online,
            'lastInformAt' => $result->lastInformAt?->format(DATE_ATOM),
            'uptime' => $result->uptimeSeconds,
        ]]);
    }

    public function reboot(Request $request, string $code, int $ont): RedirectResponse
    {
        $ticket = $this->fieldTickets->find($request->user(), $code);

        try {
            $done = $this->onts->reboot($ticket->customer_id, $ont);
        } catch (IntegrationException $exception) {
            return $this->back($ticket->code)->withErrors(['ont' => 'Reboot tidak dikirim: '.$exception->getMessage()]);
        }

        return $this->back($ticket->code)->with('status', $done
            ? 'ONT sedang di-reboot; koneksi pelanggan putus 1–3 menit.'
            : 'Reboot diantre: ONT tidak menjawab sekarang. GenieACS menjalankannya saat ONT terhubung lagi.');
    }

    private function back(string $code): RedirectResponse
    {
        return redirect()->to(route('teknisi.tickets.show', $code).'#perangkat');
    }
}
