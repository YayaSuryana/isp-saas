<?php

namespace App\Modules\Device\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'device', 'status' => 'ok']);
    }
}
