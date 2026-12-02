<?php

namespace App\Modules\Helpdesk\Http\Controllers;

use App\Modules\Billing\Services\BillingSettings;
use App\Modules\Core\Services\LocationDirectory;
use App\Modules\Core\Services\UserDirectory;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Helpdesk\Http\Requests\TicketReplyRequest;
use App\Modules\Helpdesk\Http\Requests\TicketRequest;
use App\Modules\Helpdesk\Http\Requests\TicketUpdateRequest;
use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketReply;
use App\Modules\Helpdesk\Services\GamasService;
use App\Modules\Helpdesk\Services\HelpdeskSettings;
use App\Modules\Helpdesk\Services\TicketPriority;
use App\Modules\Helpdesk\Services\TicketService;
use App\Modules\Helpdesk\Services\TicketStatus;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tickets (decisions TKT-A to TKT-E). Branch scope comes from the Ticket
 * model (BelongsToBranch): a ticket of another branch is a 404.
 */
class TicketController
{
    public const FILTERS = ['active' => 'Aktif', 'late' => 'Lewat SLA', 'open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Selesai'];

    public function __construct(
        private TicketService $tickets,
        private CustomerDirectory $customers,
        private UserDirectory $users,
    ) {}

    public function index(Request $request, GamasService $gamas, LocationDirectory $locations, TenantContext $tenantContext): View
    {
        $status = array_key_exists((string) $request->query('status'), self::FILTERS) ? (string) $request->query('status') : 'active';
        $priority = TicketPriority::tryFrom((string) $request->query('priority'));
        $mine = $request->query('assigned') === 'me';
        $search = trim((string) $request->query('q'));

        $tickets = Ticket::query()
            ->when(in_array($status, ['active', 'late'], true), fn ($query) => $query->where('status', '!=', TicketStatus::Resolved->value))
            ->when($status === 'late', fn ($query) => $query->where('due_at', '<', now()))
            ->when(in_array($status, ['open', 'in_progress', 'resolved'], true), fn ($query) => $query->where('status', $status))
            ->when($priority !== null, fn ($query) => $query->where('priority', $priority->value))
            ->when($mine, fn ($query) => $query->where('assigned_to', $request->user()->id))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('code', "%{$search}%")->orWhereLike('subject', "%{$search}%")
                ->orWhereIn('customer_id', $this->customers->idsMatching($search))))
            ->orderByRaw('case when status = ? then 1 else 0 end', [TicketStatus::Resolved->value])
            ->orderBy('due_at')->orderByDesc('resolved_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $timezone = BillingSettings::forTenant((int) $tenantContext->id())->timezone;
        $visibleAreas = array_column($locations->areas(), 'name', 'id');
        $activeGamas = Gamas::query()->where('status', GamasService::ACTIVE)->whereIn('area_id', array_keys($visibleAreas))->orderByDesc('start_time')->get();

        return view('helpdesk::tickets.index', [
            'tickets' => $tickets,
            'status' => $status,
            'priority' => $priority,
            'mine' => $mine,
            'search' => $search,
            'stats' => [
                'active' => Ticket::query()->where('status', '!=', TicketStatus::Resolved->value)->count(),
                'late' => Ticket::query()->where('status', '!=', TicketStatus::Resolved->value)->where('due_at', '<', now())->count(),
                'resolvedToday' => Ticket::query()->where('status', TicketStatus::Resolved->value)
                    ->where('resolved_at', '>=', CarbonImmutable::now($timezone)->startOfDay()->utc())->count(),
            ],
            'customers' => $this->customers->summaries($tickets->pluck('customer_id')->all()),
            'technicians' => $this->users->profiles($tickets->pluck('assigned_to')->filter()->values()->all()),
            'activeGamas' => $activeGamas,
            'areaNames' => $visibleAreas,
            'affected' => $activeGamas->mapWithKeys(fn (Gamas $item): array => [$item->id => $gamas->affectedCount($item->area_id)])->all(),
            'timezone' => $timezone,
        ]);
    }

    public function create(Request $request): View
    {
        return view('helpdesk::tickets.create', [
            'customers' => $this->customers->options(),
            'categories' => $this->tickets->categories(),
            'technicians' => $this->users->technicians(),
            'selectedCustomer' => $request->integer('customer') ?: null,
            'sla' => HelpdeskSettings::forTenant((int) app(TenantContext::class)->id())->slaHours,
        ]);
    }

    public function store(TicketRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->create([
            'customer_id' => $request->integer('customer_id'),
            'category_id' => $request->integer('category_id'),
            'priority' => (string) $request->string('priority'),
            'subject' => (string) $request->string('subject'),
            'description' => $request->input('description'),
            'assigned_to' => $request->filled('assigned_to') ? $request->integer('assigned_to') : null,
        ]);

        return redirect()->route('tickets.show', $ticket)->with('status', "Tiket {$ticket->code} dibuat.");
    }

    public function show(Ticket $ticket, GamasService $gamas, LocationDirectory $locations, TenantContext $tenantContext): View
    {
        $replies = TicketReply::query()->where('ticket_id', $ticket->id)->orderBy('id')->get();
        $userIds = array_values(array_filter([...$replies->pluck('user_id')->all(), $ticket->assigned_to]));

        return view('helpdesk::tickets.show', [
            'ticket' => $ticket,
            'replies' => $replies,
            'customer' => $this->customers->contact($ticket->customer_id),
            'users' => $this->users->profiles($userIds),
            'category' => $this->tickets->categories()[$ticket->category_id] ?? '–',
            'branch' => $locations->branches()[$ticket->branch_id] ?? '–',
            'technicians' => $this->users->technicians($ticket->branch_id),
            'gamasOptions' => $gamas->activeForCustomer($ticket->customer_id),
            'linkedGamas' => $ticket->gamas_id === null ? null : Gamas::query()->find($ticket->gamas_id),
            'timezone' => BillingSettings::forTenant((int) $tenantContext->id())->timezone,
        ]);
    }

    public function update(TicketUpdateRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->update($ticket, [
            'status' => (string) $request->string('status'),
            'priority' => (string) $request->string('priority'),
            'assigned_to' => $request->filled('assigned_to') ? $request->integer('assigned_to') : null,
            'gamas_id' => $request->filled('gamas_id') ? $request->integer('gamas_id') : null,
        ]);

        return redirect()->route('tickets.show', $ticket)->with('status', "Tiket {$ticket->code} diperbarui.");
    }

    public function reply(TicketReplyRequest $request, Ticket $ticket): RedirectResponse
    {
        $internal = $request->boolean('is_internal');
        $this->tickets->reply($ticket, $request->user()->id, (string) $request->string('message'), $internal);

        return redirect()->to(route('tickets.show', $ticket).'#percakapan')->with('status', $internal ? 'Catatan internal ditambahkan.' : 'Balasan ditambahkan.');
    }
}
