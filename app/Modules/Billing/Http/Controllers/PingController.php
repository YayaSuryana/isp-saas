<?php

namespace App\Modules\Billing\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'billing', 'status' => 'ok']);
    }
}
