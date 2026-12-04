<?php

namespace App\Modules\Helpdesk\Http\Controllers\Portal;

use App\Modules\Core\Services\UserDirectory;
use App\Modules\Customer\Services\PortalCustomer;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketReply;
use App\Modules\Helpdesk\Services\TicketPriority;
use App\Modules\Helpdesk\Services\TicketService;
use App\Modules\Helpdesk\Services\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Bantuan in the customer portal (customer-tiket.png without live chat):
 * the customer's tickets, a new ticket, replies. New tickets get normal
 * priority and no technician, so they land in the Helpdesk queue like any
 * other. Internal notes are never shown.
 */
class TicketController
{
    public const CREATE_LIMIT = 5;

    public const CREATE_WINDOW = 60 * 60;

    public const MESSAGE_MAX = 2000;

    public function __construct(
        private PortalCustomer $customer,
        private TicketService $tickets,
    ) {}

    public function index(): View
    {
        $tickets = $this->query()->orderByDesc('created_at')->orderByDesc('id')->get();
        [$resolved, $active] = $tickets->partition(fn (Ticket $ticket): bool => $ticket->status === TicketStatus::Resolved->value);

        return view('helpdesk::portal.index', [
            'active' => $active->values(),
            'resolved' => $resolved->values(),
            'categories' => $this->tickets->categories(),
        ]);
    }

    public function create(): View
    {
        return view('helpdesk::portal.create', ['categories' => $this->tickets->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $categories = $this->tickets->categories();
        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::in(array_keys($categories))],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:'.self::MESSAGE_MAX],
        ], [
            'category_id.required' => 'Pilih jenis masalah.',
            'category_id.in' => 'Pilih jenis masalah dari daftar.',
            'subject.required' => 'Judul wajib diisi.',
            'subject.max' => 'Judul paling banyak 150 karakter.',
            'description.required' => 'Ceritakan masalahnya.',
            'description.max' => 'Cerita paling banyak '.self::MESSAGE_MAX.' karakter.',
        ]);

        $key = 'portal-ticket:'.$this->customer->id();

        if (RateLimiter::tooManyAttempts($key, self::CREATE_LIMIT)) {
            return back()->withInput()->withErrors(['portal' => 'Anda sudah membuat '.self::CREATE_LIMIT.' tiket dalam satu jam terakhir. Balas tiket yang ada, atau coba lagi nanti.']);
        }

        $ticket = $this->tickets->create([
            'customer_id' => $this->customer->id(),
            'category_id' => (int) $data['category_id'],
            'priority' => TicketPriority::Normal->value,
            'subject' => $data['subject'],
            'description' => $data['description'],
            'assigned_to' => null,
        ]);
        RateLimiter::hit($key, self::CREATE_WINDOW);

        return redirect()->route('portal.tickets.show', $ticket->code)->with('status', "Tiket {$ticket->code} terkirim. Tim kami akan membalas di sini.");
    }

    public function show(string $code, UserDirectory $users): View
    {
        $ticket = $this->query()->where('code', $code)->firstOrFail();
        $replies = TicketReply::query()->where('ticket_id', $ticket->id)->where('is_internal', false)->orderBy('id')->get();

        return view('helpdesk::portal.show', [
            'ticket' => $ticket,
            'replies' => $replies,
            'staff' => $users->authorNames(array_values(array_unique(array_filter($replies->pluck('user_id')->all())))),
            'category' => $this->tickets->categories()[$ticket->category_id] ?? null,
        ]);
    }

    public function reply(Request $request, string $code): RedirectResponse
    {
        $ticket = $this->query()->where('code', $code)->firstOrFail();

        if ($ticket->status === TicketStatus::Resolved->value) {
            return back()->withErrors(['portal' => 'Tiket ini sudah selesai. Buat tiket baru bila masalahnya muncul lagi.']);
        }

        $data = $request->validate(
            ['message' => ['required', 'string', 'max:'.self::MESSAGE_MAX]],
            ['message.required' => 'Tulis pesan balasan.', 'message.max' => 'Pesan paling banyak '.self::MESSAGE_MAX.' karakter.'],
        );

        $this->tickets->replyAsCustomer($ticket, $this->customer->id(), $data['message']);

        return redirect()->to(route('portal.tickets.show', $ticket->code).'#percakapan')->with('status', 'Balasan terkirim.');
    }

    /**
     * @return Builder<Ticket>
     */
    private function query(): Builder
    {
        return Ticket::query()->where('customer_id', $this->customer->id());
    }
}
