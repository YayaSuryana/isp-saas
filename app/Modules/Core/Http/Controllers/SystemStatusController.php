<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Billing\Services\IsolirService;
use App\Modules\Core\Models\SystemAlert;
use App\Modules\Core\Services\SystemAlerts;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * System Status (decision ISO-F): alerts for the NOC with retry and
 * dismiss (core.alerts.manage), today's auto-isolation (billing.view or
 * core.alerts.manage), and the server queue for Superadmin.
 */
class SystemStatusController
{
    public function index(Request $request, SystemAlerts $alerts, IsolirService $isolir, TenantContext $tenantContext): View
    {
        $user = $request->user();
        $canManage = $user->can('core.alerts.manage');

        return view('core::system-status', [
            'canManage' => $canManage,
            'alerts' => $canManage ? $alerts->open() : null,
            'isolation' => $canManage || $user->can('billing.view') ? $isolir->summary((int) $tenantContext->id(), now()) : null,
            'queue' => $user->isSuperadmin() ? $alerts->queueHealth() : null,
        ]);
    }

    public function retry(Request $request, SystemAlert $alert, SystemAlerts $alerts): RedirectResponse
    {
        abort_if($alert->resolved_at !== null, 404);

        if (! $alerts->retry($alert, $request->user()->id)) {
            return back()->withErrors(['alert' => 'Job yang gagal sudah tidak tersimpan, jadi tidak bisa dicoba lagi. Tandai selesai bila masalahnya sudah ditangani.']);
        }

        return back()->with('status', "Job \"{$alert->title}\" diantrekan ulang.");
    }

    public function dismiss(Request $request, SystemAlert $alert, SystemAlerts $alerts): RedirectResponse
    {
        abort_if($alert->resolved_at !== null, 404);

        $alerts->dismiss($alert, $request->user()->id);

        return back()->with('status', "Peringatan \"{$alert->title}\" ditandai selesai.");
    }
}
