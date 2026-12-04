<?php

namespace App\Modules\Helpdesk\Http\Controllers\Field;

use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Gis\Services\CustomerLocations;
use App\Modules\Helpdesk\Http\Requests\FieldReportRequest;
use App\Modules\Helpdesk\Services\FieldReport;
use App\Modules\Helpdesk\Services\FieldStatus;
use App\Modules\Helpdesk\Services\FieldTickets;
use App\Modules\Helpdesk\Services\FieldWork;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Field form (S4.7, teknisi-form.png): field status, note, internal switch,
 * and photos. Each form carries a submission key, so a second send of the
 * same form writes nothing (FieldWork).
 */
class FieldReportController
{
    public function __construct(private FieldTickets $fieldTickets) {}

    public function create(Request $request, string $code, CustomerDirectory $customers, CustomerLocations $locations, TenantContext $tenantContext): View
    {
        $ticket = $this->fieldTickets->find($request->user(), $code);

        return view('helpdesk::field.report', [
            'ticket' => $ticket,
            'customer' => $customers->contact($ticket->customer_id),
            'odp' => $locations->fieldOdp($ticket->customer_id),
            'statuses' => FieldStatus::cases(),
            'current' => FieldStatus::tryFrom((string) $ticket->field_status),
            'submissionKey' => (string) Str::uuid(),
            'maxPhotos' => FieldReportRequest::MAX_PHOTOS,
            'timezone' => BillingSettings::forTenant((int) $tenantContext->id())->timezone,
        ]);
    }

    public function store(FieldReportRequest $request, string $code, FieldWork $work): RedirectResponse|JsonResponse
    {
        $ticket = $this->fieldTickets->find($request->user(), $code);
        $status = FieldStatus::from((string) $request->validated('field_status'));

        $result = $work->submit($ticket, (int) $request->user()->getAuthIdentifier(), new FieldReport(
            (string) $request->validated('submission_key'),
            $status,
            trim((string) $request->validated('note')),
            $request->boolean('is_internal'),
            array_values($request->file('photos', [])),
        ));

        $message = $result['replayed']
            ? 'Tindakan ini sudah tersimpan sebelumnya; tidak dicatat dua kali.'
            : "Tindakan tersimpan. Status lapangan: {$status->label()}.";
        $target = route('teknisi.tickets.show', $ticket->code);

        if ($request->expectsJson()) {
            session()->flash('status', $message);

            return response()->json(['message' => $message, 'redirect' => $target, 'replayed' => $result['replayed']], $result['replayed'] ? 200 : 201);
        }

        return redirect()->to($target)->with('status', $message);
    }
}
