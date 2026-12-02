<?php

namespace App\Modules\Helpdesk\Http\Controllers;

use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Helpdesk\Http\Requests\GamasRequest;
use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\NotificationBroadcast;
use App\Modules\Helpdesk\Models\NotificationLog;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Services\BroadcastService;
use App\Modules\Helpdesk\Services\DeliveryStatus;
use App\Modules\Helpdesk\Services\GamasService;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mass outages (decisions GMS-A to GMS-D). A user tied to a branch sees the
 * GAMAS of that branch's areas only.
 */
class GamasController
{
    public function __construct(
        private GamasService $gamas,
        private BroadcastService $broadcasts,
        private LocationDirectory $locations,
    ) {}

    public function index(TenantContext $tenantContext): View
    {
        $areas = $this->areaNames();
        $items = Gamas::query()->whereIn('area_id', array_keys($areas))
            ->orderByRaw('case when status = ? then 0 else 1 end', [GamasService::ACTIVE])->orderByDesc('start_time')
            ->paginate(20);
        $broadcasts = NotificationBroadcast::query()->whereIn('gamas_id', $items->pluck('id'))->orderBy('id')->get()->groupBy('gamas_id');

        return view('helpdesk::gamas.index', [
            'items' => $items,
            'areas' => $areas,
            'progress' => $broadcasts->map(fn ($list) => $this->broadcasts->progress($list->last()))->all(),
            'latest' => $broadcasts->map(fn ($list) => $list->last())->all(),
            'timezone' => BillingSettings::forTenant((int) $tenantContext->id())->timezone,
        ]);
    }

    public function create(TenantContext $tenantContext): View
    {
        $timezone = BillingSettings::forTenant((int) $tenantContext->id())->timezone;

        return view('helpdesk::gamas.create', [
            'areas' => collect($this->locations->areas())->mapWithKeys(fn (array $area): array => [
                $area['id'] => $area['name'].' · '.$this->gamas->affectedCount($area['id']).' pelanggan aktif',
            ])->all(),
            'now' => now($timezone)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(GamasRequest $request): RedirectResponse
    {
        $notify = $request->boolean('notify');
        $gamas = $this->gamas->declare($request->gamas(), $notify, $request->user()->id);

        return redirect()->route('tickets.gamas.show', $gamas)->with('status', $notify
            ? 'GAMAS ditetapkan. Pemberitahuan ke pelanggan terdampak dikirim bertahap.'
            : 'GAMAS ditetapkan tanpa pemberitahuan ke pelanggan.');
    }

    public function show(Request $request, Gamas $gamas, CustomerDirectory $customers, TenantContext $tenantContext): View
    {
        $areas = $this->areaNames();
        abort_unless(array_key_exists($gamas->area_id, $areas), 404);

        $statusFilter = DeliveryStatus::tryFrom((string) $request->query('delivery'));
        $logs = NotificationLog::query()->where('gamas_id', $gamas->id)
            ->when($statusFilter !== null, fn ($query) => $query->where('status', $statusFilter->value))
            ->orderBy('broadcast_id')->orderBy('id')
            ->paginate(25)->withQueryString();
        $broadcasts = collect($this->gamas->broadcastsOf($gamas));

        return view('helpdesk::gamas.show', [
            'gamas' => $gamas,
            'areaName' => $areas[$gamas->area_id],
            'affected' => $this->gamas->affectedCount($gamas->area_id),
            'broadcasts' => $broadcasts,
            'progress' => $broadcasts->mapWithKeys(fn (NotificationBroadcast $broadcast): array => [$broadcast->id => $this->broadcasts->progress($broadcast)])->all(),
            'logs' => $logs,
            'statusFilter' => $statusFilter,
            'customers' => $customers->summaries($logs->pluck('customer_id')->filter()->values()->all()),
            'tickets' => Ticket::query()->where('gamas_id', $gamas->id)->orderBy('id')->get(),
            'timezone' => BillingSettings::forTenant((int) $tenantContext->id())->timezone,
        ]);
    }

    public function resolve(Request $request, Gamas $gamas): RedirectResponse
    {
        abort_unless(array_key_exists($gamas->area_id, $this->areaNames()), 404);

        $result = $this->gamas->resolve($gamas, $request->boolean('notify'), $request->user()->id);
        $parts = array_filter([
            'GAMAS ditandai pulih.',
            $result['cancelled'] ? 'Pemberitahuan gangguan yang belum terkirim dibatalkan.' : null,
            $result['tickets'] > 0 ? "{$result['tickets']} tiket terkait diselesaikan." : null,
            $result['notified'] ? 'Pemberitahuan pulih dikirim bertahap.' : null,
        ]);

        return redirect()->route('tickets.gamas.show', $gamas)->with('status', implode(' ', $parts));
    }

    public function cancel(Request $request, Gamas $gamas, NotificationBroadcast $broadcast): RedirectResponse
    {
        abort_unless($broadcast->gamas_id === $gamas->id && array_key_exists($gamas->area_id, $this->areaNames()), 404);

        $cancelled = $this->broadcasts->cancel($broadcast, $request->user()->id);

        return redirect()->route('tickets.gamas.show', $gamas)->with('status', $cancelled
            ? 'Siaran dibatalkan. Pesan yang sudah terkirim tetap tercatat.'
            : 'Siaran sudah selesai, tidak ada yang dibatalkan.');
    }

    /**
     * @return array<int, string> visible area id => name
     */
    private function areaNames(): array
    {
        return array_column($this->locations->areas(), 'name', 'id');
    }
}
