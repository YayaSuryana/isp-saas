<?php

namespace App\Modules\Helpdesk\Http\Controllers\Field;

use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Billing\Services\PackageDirectory;
use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Core\Services\UserDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Device\Services\CustomerOnts;
use App\Modules\Gis\Services\CustomerLocations;
use App\Modules\Helpdesk\Models\TicketAttachment;
use App\Modules\Helpdesk\Models\TicketReply;
use App\Modules\Helpdesk\Services\FieldTickets;
use App\Modules\Helpdesk\Services\TicketService;
use App\Modules\Network\Services\RouterDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ticket detail in the field (S4.7, teknisi-detail.png): customer, location
 * with the ODP, conversation, and the internet service with its ONTs.
 */
class FieldTicketController
{
    public function __construct(private FieldTickets $fieldTickets) {}

    public function show(
        Request $request,
        string $code,
        CustomerDirectory $customers,
        CustomerLocations $locations,
        CustomerOnts $onts,
        UserDirectory $users,
        LocationDirectory $places,
        PackageDirectory $packages,
        RouterDirectory $routers,
        TicketService $tickets,
        TenantContext $tenantContext,
    ): View {
        $ticket = $this->fieldTickets->find($request->user(), $code);
        $card = $customers->fieldCard($ticket->customer_id);
        abort_if($card === null, 404);

        $replies = TicketReply::query()->with('attachments')->where('ticket_id', $ticket->id)->orderBy('id')->get();
        $services = $card['services'];

        return view('helpdesk::field.show', [
            'ticket' => $ticket,
            'customer' => $card,
            'location' => $locations->of($ticket->customer_id),
            'odp' => $locations->fieldOdp($ticket->customer_id),
            'replies' => $replies,
            'authors' => $users->authorNames(array_values(array_unique(array_filter($replies->pluck('user_id')->all())))),
            'category' => $tickets->categories()[$ticket->category_id] ?? null,
            'branch' => $places->branches()[$ticket->branch_id] ?? null,
            'packages' => $packages->names(array_column($services, 'packageId')),
            'routers' => $routers->routerNames(array_column($services, 'routerId')),
            'profiles' => $routers->profileNames(array_column($services, 'profileId')),
            'onts' => $onts->of($ticket->customer_id),
            'tiles' => config('gis.tiles'),
            'timezone' => BillingSettings::forTenant((int) $tenantContext->id())->timezone,
        ]);
    }

    /**
     * Distances from the technician's phone (Geolocation, asked when the
     * button is pressed) to the customer and the ODP, measured by PostGIS.
     * The position is not stored: live tracking is out of scope.
     */
    public function distance(Request $request, string $code, CustomerLocations $locations): JsonResponse
    {
        $ticket = $this->fieldTickets->find($request->user(), $code);
        $position = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.*' => 'Lokasi perangkat tidak terbaca.',
            'longitude.*' => 'Lokasi perangkat tidak terbaca.',
        ]);

        $odp = $locations->fieldOdp($ticket->customer_id);
        $distances = $locations->distancesFrom($ticket->customer_id, (float) $position['latitude'], (float) $position['longitude'], $odp['id'] ?? null);

        if ($distances === null) {
            return response()->json(['message' => 'Lokasi pelanggan belum dipetakan, jarak tidak bisa dihitung.'], 422);
        }

        return response()->json([
            'customer' => $distances['customer'],
            'odp' => $distances['odp'],
            'odpCode' => $odp['code'] ?? null,
            'text' => self::distanceText($distances['customer'], $distances['odp'], $odp['code'] ?? null),
        ]);
    }

    public function photo(Request $request, string $code, int $attachment): StreamedResponse
    {
        $ticket = $this->fieldTickets->find($request->user(), $code);
        $photo = TicketAttachment::query()->where('ticket_id', $ticket->id)->findOrFail($attachment);
        abort_unless(Storage::disk(TicketAttachment::DISK)->exists($photo->path), 404);

        return Storage::disk(TicketAttachment::DISK)->response($photo->path, null, [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public static function metres(float $metres): string
    {
        return $metres >= 1000
            ? number_format($metres / 1000, 1, ',', '.').' km'
            : number_format($metres, 0, ',', '.').' m';
    }

    private static function distanceText(float $customer, ?float $odp, ?string $odpCode): string
    {
        $text = 'Rumah pelanggan '.self::metres($customer).' dari posisi Anda';

        return $odp === null ? $text.'.' : $text.', '.$odpCode.' '.self::metres($odp).'.';
    }
}
