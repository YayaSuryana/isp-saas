<?php

namespace App\Modules\Helpdesk\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'helpdesk', 'status' => 'ok']);
    }
}
