<?php

namespace App\Modules\Reporting\Http\Controllers;

use App\Modules\Core\Services\CoreSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard. Billing and Wallet figures stay empty until those modules
 * exist; the shortcuts show Core data, which already exists.
 */
class DashboardController
{
    public function __invoke(Request $request, CoreSummary $coreSummary): View
    {
        return view('reporting::dashboard', [
            'core' => $request->user()->can('core.view') ? $coreSummary->counts() : null,
        ]);
    }
}
