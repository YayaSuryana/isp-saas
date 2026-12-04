<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Services\UserDirectory;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A Teknisi works from /teknisi (S4.7-E). Of the admin panel only the
 * screens listed in admin-menu.technician_routes stay open (installation,
 * routers, ONTs, map); any other admin page sends them back to /teknisi.
 * Permissions are unchanged: this only narrows which screens are used.
 */
class KeepTechniciansInField
{
    /** @var list<string> */
    private const ALWAYS_OPEN = ['teknisi.*', 'login', 'login.*', 'logout', 'health'];

    public function __construct(private UserDirectory $users) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $route = $request->route();

        if ($user === null || $route?->getName() === null || $request->routeIs(...self::ALWAYS_OPEN, ...config('admin-menu.technician_routes'))) {
            return $next($request);
        }

        if (! $this->users->isTechnician($user)) {
            return $next($request);
        }

        abort_if($request->expectsJson(), Response::HTTP_FORBIDDEN);

        return redirect()->route('teknisi.index');
    }
}
