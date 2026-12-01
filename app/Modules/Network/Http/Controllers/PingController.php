<?php

namespace App\Modules\Network\Http\Controllers;

use Illuminate\Http\JsonResponse;

class PingController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['module' => 'network', 'status' => 'ok']);
    }
}
