<?php

namespace App\Modules\Helpdesk\Http\Middleware;

use App\Modules\Core\Services\UserDirectory;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The /teknisi screens (S4.7) are for the Teknisi role, and Superadmin for
 * testing. Every other role gets a 403.
 */
class EnsureFieldUser
{
    public function __construct(private UserDirectory $users) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user !== null && ($this->users->isTechnician($user) || $this->users->isSuperadmin($user)), 403, 'Halaman ini khusus teknisi.');

        return $next($request);
    }
}
