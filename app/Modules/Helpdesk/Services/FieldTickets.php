<?php

namespace App\Modules\Helpdesk\Services;

use App\Modules\Core\Services\UserDirectory;
use App\Modules\Helpdesk\Models\Ticket;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tickets a user may open in the field screens (S4.7), on top of the tenant
 * and branch scopes of the Ticket model: a technician only those assigned
 * to them; Superadmin, for testing, every ticket of the tenant that has a
 * technician (decision S4.7-5). Anything else is a 404.
 */
class FieldTickets
{
    public function __construct(private UserDirectory $users) {}

    /**
     * @return Builder<Ticket>
     */
    public function query(Authenticatable $user): Builder
    {
        return Ticket::query()->when(
            $this->users->isTechnician($user),
            fn (Builder $query) => $query->where('assigned_to', $user->getAuthIdentifier()),
            fn (Builder $query) => $query->whereNotNull('assigned_to'),
        );
    }

    public function find(Authenticatable $user, string $code): Ticket
    {
        return $this->query($user)->where('code', $code)->firstOrFail();
    }
}
