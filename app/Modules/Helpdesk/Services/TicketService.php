<?php

namespace App\Modules\Helpdesk\Services;

use App\Modules\Core\Services\AuditTrail;
use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Helpdesk\Models\Gamas;
use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketCategory;
use App\Modules\Helpdesk\Models\TicketReply;
use App\Shared\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Tickets (KAK Modul 7; decisions TKT-A to TKT-E). Runs in the active tenant.
 *
 * - Code TIK-00001, per tenant, drawn under an advisory lock.
 * - Branch = the customer's branch (R1 branch scope).
 * - SLA: due_at = created_at + hours of the priority (calendar hours,
 *   helpdesk.sla_hours_*); recomputed when the priority changes.
 * - resolved_at is set when the ticket becomes Selesai, cleared on reopen.
 * - Every change is in audit_logs; replies may be internal notes.
 */
class TicketService
{
    /** @var list<string> */
    public const DEFAULT_CATEGORIES = ['Gangguan koneksi', 'Internet lambat', 'Perangkat (ONT/router)', 'Tagihan', 'Permintaan layanan'];

    public function __construct(
        private CustomerDirectory $customers,
        private AuditTrail $audit,
        private TenantContext $tenantContext,
    ) {}

    /**
     * @param  array{customer_id: int, category_id: int, priority: string, subject: string, description: ?string, assigned_to: ?int, gamas_id?: ?int}  $data
     */
    public function create(array $data): Ticket
    {
        $tenantId = (int) $this->tenantContext->id();
        $location = $this->customers->locationOf($data['customer_id'])
            ?? throw new InvalidArgumentException('Pelanggan tidak ditemukan.');
        $priority = TicketPriority::from($data['priority']);

        return DB::transaction(function () use ($tenantId, $data, $location, $priority): Ticket {
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ["ticket-number:{$tenantId}"]);

            $ticket = Ticket::query()->create([
                ...$data,
                'tenant_id' => $tenantId,
                'code' => $this->nextCode($tenantId),
                'branch_id' => $location['branchId'],
                'status' => TicketStatus::Open->value,
                'due_at' => $this->dueAt($tenantId, $priority, now()),
            ]);
            $this->audit->created($ticket);

            return $ticket;
        });
    }

    /**
     * Status, priority, technician, or GAMAS link.
     *
     * @param  array{status?: string, priority?: string, assigned_to?: ?int, gamas_id?: ?int}  $changes
     */
    public function update(Ticket $ticket, array $changes): void
    {
        DB::transaction(function () use ($ticket, $changes): void {
            if (isset($changes['priority']) && $changes['priority'] !== $ticket->priority) {
                $changes['due_at'] = $this->dueAt($ticket->tenant_id, TicketPriority::from($changes['priority']), $ticket->created_at);
            }

            if (isset($changes['status']) && $changes['status'] !== $ticket->status) {
                $changes['resolved_at'] = $changes['status'] === TicketStatus::Resolved->value ? now() : null;
            }

            $this->audit->saveChanges($ticket, $changes);
        });
    }

    public function reply(Ticket $ticket, int $userId, string $message, bool $internal): TicketReply
    {
        return TicketReply::query()->create([
            'tenant_id' => $ticket->tenant_id, 'ticket_id' => $ticket->id, 'user_id' => $userId,
            'message' => $message, 'is_internal' => $internal,
        ]);
    }

    /**
     * A reply from the customer in the portal (decision PRT-G): never
     * internal. The caller refuses replies to resolved tickets.
     */
    public function replyAsCustomer(Ticket $ticket, int $customerId, string $message): TicketReply
    {
        $reply = TicketReply::query()->create([
            'tenant_id' => $ticket->tenant_id, 'ticket_id' => $ticket->id, 'customer_id' => $customerId,
            'message' => $message, 'is_internal' => false,
        ]);
        $this->audit->created($reply);

        return $reply;
    }

    /**
     * Closes the open tickets linked to a recovered GAMAS, with a reply the
     * customer may see (decision GMS-C).
     *
     * @return int tickets closed
     */
    public function resolveForGamas(Gamas $gamas, int $userId): int
    {
        $tickets = Ticket::query()->where('gamas_id', $gamas->id)->where('status', '!=', TicketStatus::Resolved->value)->get();

        foreach ($tickets as $ticket) {
            $this->update($ticket, ['status' => TicketStatus::Resolved->value]);
            $this->reply($ticket, $userId, "Diselesaikan otomatis: gangguan massal \"{$gamas->title}\" sudah pulih.", false);
        }

        return $tickets->count();
    }

    /**
     * Seconds left until the SLA ends (negative when late); null when resolved.
     */
    public static function secondsLeft(Ticket $ticket): ?int
    {
        if ($ticket->status === TicketStatus::Resolved->value || $ticket->due_at === null) {
            return null;
        }

        return (int) now()->diffInSeconds($ticket->due_at, false);
    }

    /**
     * "01:15" (hours:minutes); days are written out from 24 hours: "1h 03:20".
     */
    public static function formatDuration(int $seconds): string
    {
        $seconds = abs($seconds);
        $days = intdiv($seconds, 86400);
        $clock = sprintf('%02d:%02d', intdiv($seconds % 86400, 3600), intdiv($seconds % 3600, 60));

        return $days > 0 ? "{$days}h {$clock}" : $clock;
    }

    /**
     * Categories of the tenant; the defaults are created the first time.
     *
     * @return array<int, string> id => name
     */
    public function categories(): array
    {
        if (! TicketCategory::query()->exists()) {
            foreach (self::DEFAULT_CATEGORIES as $name) {
                TicketCategory::query()->create(['tenant_id' => $this->tenantContext->id(), 'name' => $name]);
            }
        }

        return TicketCategory::query()->orderBy('id')->pluck('name', 'id')->all();
    }

    private function dueAt(int $tenantId, TicketPriority $priority, \DateTimeInterface $from): CarbonImmutable
    {
        return CarbonImmutable::instance($from)->addHours(HelpdeskSettings::forTenant($tenantId)->slaHours[$priority->value]);
    }

    private function nextCode(int $tenantId): string
    {
        $last = DB::table('tickets')->where('tenant_id', $tenantId)->where('code', 'like', 'TIK-%')->max('code');
        $next = $last === null ? 1 : (int) substr((string) $last, 4) + 1;

        return 'TIK-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
