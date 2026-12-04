<?php

namespace App\Modules\Helpdesk\Http\Controllers\Field;

use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Billing\Services\PackageDirectory;
use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Gis\Services\CustomerLocations;
use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Services\FieldTickets;
use App\Modules\Helpdesk\Services\GamasService;
use App\Modules\Helpdesk\Services\TicketPriority;
use App\Modules\Helpdesk\Services\TicketStatus;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Taskboard of the technician (S4.7, teknisi-taskboard.png): active GAMAS,
 * counts, search, status and priority filters, and the tickets of today
 * and later, most urgent SLA first.
 */
class TaskboardController
{
    public const STATUSES = ['active' => 'Aktif', 'open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Selesai hari ini'];

    public function __construct(
        private FieldTickets $fieldTickets,
        private CustomerDirectory $customers,
    ) {}

    public function index(Request $request, LocationDirectory $locations, GamasService $gamasService, PackageDirectory $packages, CustomerLocations $customerLocations, TenantContext $tenantContext): View
    {
        $user = $request->user();
        $timezone = BillingSettings::forTenant((int) $tenantContext->id())->timezone;
        $startOfToday = CarbonImmutable::now($timezone)->startOfDay();
        $endOfToday = $startOfToday->endOfDay();

        $status = array_key_exists((string) $request->query('status'), self::STATUSES) ? (string) $request->query('status') : 'active';
        $priority = TicketPriority::tryFrom((string) $request->query('priority'));
        $search = trim((string) $request->query('q'));

        $mine = fn (): Builder => $this->fieldTickets->query($user);
        $active = fn (): Builder => $mine()->where('status', '!=', TicketStatus::Resolved->value);
        $resolvedToday = fn (): Builder => $mine()->where('status', TicketStatus::Resolved->value)->where('resolved_at', '>=', $startOfToday->utc());

        $base = $status === 'resolved' ? $resolvedToday() : $active();
        $statusCounts = [
            'active' => $active()->count(),
            'open' => $active()->where('status', TicketStatus::Open->value)->count(),
            'in_progress' => $active()->where('status', TicketStatus::InProgress->value)->count(),
            'resolved' => $resolvedToday()->count(),
        ];
        $priorityCounts = (clone $base)
            ->when(in_array($status, ['open', 'in_progress'], true), fn (Builder $query) => $query->where('status', $status))
            ->selectRaw('priority, count(*) as total')->groupBy('priority')->pluck('total', 'priority')->map(fn ($total): int => (int) $total)->all();

        /** @var Collection<int, Ticket> $tickets */
        $tickets = $base
            ->when(in_array($status, ['open', 'in_progress'], true), fn (Builder $query) => $query->where('status', $status))
            ->when($priority !== null, fn (Builder $query) => $query->where('priority', $priority->value))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('code', "%{$search}%")->orWhereLike('subject', "%{$search}%")
                ->orWhereIn('customer_id', $this->customers->idsMatching($search))))
            ->when($status === 'resolved', fn (Builder $query) => $query->orderByDesc('resolved_at'), fn (Builder $query) => $query->orderBy('due_at'))
            ->orderBy('id')
            ->limit(100)
            ->get();

        $customerIds = $tickets->pluck('customer_id')->all();
        $summaries = $this->customers->fieldSummaries($customerIds);

        $resolvedRows = $resolvedToday()->get(['resolved_at', 'due_at']);
        $visibleAreas = array_column($locations->areas(), 'name', 'id');
        $gamas = Gamas::query()->where('status', GamasService::ACTIVE)->whereIn('area_id', array_keys($visibleAreas))->orderByDesc('start_time')->first();

        return view('helpdesk::field.taskboard', [
            'tickets' => $tickets,
            'groups' => $status === 'resolved'
                ? ['Selesai hari ini' => $tickets]
                : array_filter([
                    'Hari ini' => $tickets->filter(fn (Ticket $ticket): bool => $ticket->due_at === null || $ticket->due_at->lte($endOfToday)),
                    'Mendatang' => $tickets->filter(fn (Ticket $ticket): bool => $ticket->due_at !== null && $ticket->due_at->gt($endOfToday)),
                ], fn (Collection $group): bool => $group->isNotEmpty()),
            'status' => $status,
            'priority' => $priority,
            'search' => $search,
            'statusCounts' => $statusCounts,
            'priorityCounts' => $priorityCounts,
            'activeByPriority' => $active()->selectRaw('priority, count(*) as total')->groupBy('priority')->pluck('total', 'priority')->map(fn ($total): int => (int) $total)->all(),
            'resolvedCount' => $resolvedRows->count(),
            'resolvedOnTime' => $resolvedRows->filter(fn (Ticket $ticket): bool => $ticket->due_at === null || $ticket->resolved_at->lte($ticket->due_at))->count(),
            'customers' => $summaries,
            'packages' => $packages->names(array_values(array_filter(array_column($summaries, 'packageId')))),
            'odps' => $customerLocations->odpsOf($customerIds),
            'gamas' => $gamas,
            'gamasArea' => $gamas === null ? null : ($visibleAreas[$gamas->area_id] ?? null),
            'gamasAffected' => $gamas === null ? 0 : $gamasService->affectedCount($gamas->area_id),
            'gamasTickets' => $gamas === null ? 0 : Ticket::query()->where('gamas_id', $gamas->id)->count(),
            'branch' => $user->branch_id === null ? null : ($locations->branches()[$user->branch_id] ?? null),
            'timezone' => $timezone,
        ]);
    }

    public function gamas(LocationDirectory $locations, GamasService $gamasService, TenantContext $tenantContext): View
    {
        $visibleAreas = array_column($locations->areas(), 'name', 'id');
        $items = Gamas::query()->where('status', GamasService::ACTIVE)->whereIn('area_id', array_keys($visibleAreas))->orderByDesc('start_time')->get();

        return view('helpdesk::field.gamas', [
            'items' => $items,
            'areas' => $visibleAreas,
            'affected' => $items->mapWithKeys(fn (Gamas $gamas): array => [$gamas->id => $gamasService->affectedCount($gamas->area_id)])->all(),
            'linked' => Ticket::query()->whereIn('gamas_id', $items->pluck('id'))->selectRaw('gamas_id, count(*) as total')->groupBy('gamas_id')->pluck('total', 'gamas_id')->all(),
            'timezone' => BillingSettings::forTenant((int) $tenantContext->id())->timezone,
        ]);
    }
}
